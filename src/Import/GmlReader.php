<?php

declare(strict_types=1);

namespace App\Import;

use App\Domain\CadastralUnit;
use App\Domain\LandType;
use App\Domain\Parcel;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use DOMDocument;
use DOMNode;
use DOMXPath;
use Generator;
use RuntimeException;
use XMLReader;

/**
 * Turns a ČÚZK file into CadastralUnit and Parcel objects.
 *
 * XMLReader walks through the file and only one object at a time is turned into a DOM tree,
 * so memory use does not grow with the size of the file.
 */
final readonly class GmlReader
{
    private const string EXTENSION = 'http://services.cuzk.cz/xsd/inspire/cp-ext/4.0';

    private const array NAMESPACES = [
        'cp' => 'http://inspire.ec.europa.eu/schemas/cp/4.0',
        'cp-ext' => self::EXTENSION,
        'gml' => 'http://www.opengis.net/gml/3.2',
        'gn' => 'http://inspire.ec.europa.eu/schemas/gn/4.0',
        'xlink' => 'http://www.w3.org/1999/xlink',
        'xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
    ];

    public function readUnit(string $source): CadastralUnit
    {
        // The unit is the first object in the file, so this stops almost immediately.
        foreach ($this->readObjects($source, 'CadastralZoning') as $xpath) {
            return new CadastralUnit(
                code: $this->idNumber($xpath, 'CZ.'),
                name: $this->text($xpath, 'cp:name//gn:text'),
                shape: $this->shape($xpath) ?? throw new RuntimeException('The unit has no outline'),
            );
        }

        throw new RuntimeException('The file contains no cadastral unit');
    }

    /** @return Generator<int, Parcel> */
    public function readParcels(string $source): Generator
    {
        foreach ($this->readObjects($source, 'CadastralParcel') as $xpath) {
            yield $this->parcel($xpath);
        }
    }

    /**
     * Finds the objects with the given name, one after another.
     *
     * @return Generator<int, DOMXPath> each one answers questions about a single object
     */
    private function readObjects(string $source, string $name): Generator
    {
        // Without this, PHP prints XML errors as warnings and the end of a damaged file looks normal.
        libxml_use_internal_errors(true);
        libxml_clear_errors();

        $reader = @XMLReader::open($source, flags: LIBXML_NONET); // "@" because we report the error ourselves
        if (!$reader instanceof XMLReader) {
            throw new RuntimeException("Cannot open $source");
        }

        while ($reader->read()) {
            if (
                $reader->nodeType === XMLReader::ELEMENT
                && $reader->localName === $name
                && $reader->namespaceURI === self::EXTENSION
            ) {
                $document = new DOMDocument();
                $object = @$reader->expand($document); // "@" because we report damaged XML ourselves, below
                if ($object === false) {
                    break;
                }
                $document->appendChild($object);

                yield $this->xpath($document);
            }
        }

        // read() returns false both at the end of the file and after an error.
        $error = libxml_get_last_error();
        if ($error !== false) {
            throw new RuntimeException(sprintf('Damaged XML at line %d: %s', $error->line, trim($error->message)));
        }
    }

    private function xpath(DOMDocument $document): DOMXPath
    {
        $xpath = new DOMXPath($document);
        foreach (self::NAMESPACES as $prefix => $uri) {
            $xpath->registerNamespace($prefix, $uri);
        }

        return $xpath;
    }

    private function parcel(DOMXPath $xpath): Parcel
    {
        $landType = $this->codeWord($xpath, 'cp-ext:landType') ?? 'nothing';

        return new Parcel(
            id: $this->idNumber($xpath, 'CPX.'),
            label: $this->text($xpath, 'cp:label'),
            areaM2: (int) $this->text($xpath, 'cp:areaValue'),
            landType: LandType::tryFrom($landType) ?? throw new RuntimeException("Unknown land type: $landType"),
            landUse: $this->codeWord($xpath, 'cp-ext:landUse'),
            changedOn: $this->date($xpath, 'cp:beginLifespanVersion'),
            shape: $this->shape($xpath),
        );
    }

    /** CPX.97434154010 with the prefix "CPX." becomes 97434154010. */
    private function idNumber(DOMXPath $xpath, string $prefix): int
    {
        $id = $this->text($xpath, '@gml:id');
        $number = substr($id, strlen($prefix));
        if (!str_starts_with($id, $prefix) || !ctype_digit($number)) {
            throw new RuntimeException("Unexpected id: $id");
        }

        return (int) $number;
    }

    /** Land type and land use are links. Their value is the last part: …/LandTypeValue/Garden */
    private function codeWord(DOMXPath $xpath, string $element): ?string
    {
        $link = $this->find($xpath, "$element/@xlink:href")[0] ?? null;

        return $link === null ? null : basename((string) $link->nodeValue);
    }

    private function date(DOMXPath $xpath, string $path): DateTimeImmutable
    {
        $text = $this->text($xpath, $path);
        $date = DateTimeImmutable::createFromFormat(DateTimeInterface::ATOM, $text);
        if ($date === false) {
            throw new RuntimeException("Unexpected date: $text");
        }

        // The file uses UTC. Shortly before midnight that is a different day than in Czechia.
        return $date->setTimezone(new DateTimeZone('Europe/Prague'));
    }

    /** Builds the text form that PostGIS reads: MULTIPOLYGON(((outline), (hole), …), …) */
    private function shape(DOMXPath $xpath): ?string
    {
        $polygons = [];
        foreach ($this->find($xpath, 'cp:geometry//gml:Polygon') as $polygon) {
            $rings = [];
            // GML always lists the outline (exterior) before the holes (interior), as PostGIS needs it.
            foreach ($this->find($xpath, '(gml:exterior | gml:interior)//gml:posList', $polygon) as $ring) {
                $rings[] = '(' . $this->swapCoordinates((string) $ring->nodeValue) . ')';
            }
            $polygons[] = '(' . implode(', ', $rings) . ')';
        }

        if ($polygons !== []) {
            return 'MULTIPOLYGON(' . implode(', ', $polygons) . ')';
        }
        if ($this->find($xpath, 'cp:geometry[not(@xsi:nil = "true")]') !== []) {
            throw new RuntimeException('Unsupported shape in ' . $this->text($xpath, '@gml:id'));
        }

        return null;
    }

    /** ČÚZK writes "latitude longitude latitude …", PostGIS expects "longitude latitude, …". */
    private function swapCoordinates(string $positions): string
    {
        $points = [];
        foreach (array_chunk(explode(' ', trim($positions)), 2) as $pair) {
            if (count($pair) !== 2) {
                throw new RuntimeException('A shape has a latitude without a longitude');
            }
            $points[] = "$pair[1] $pair[0]";
        }

        return implode(', ', $points);
    }

    /** Text of a value that must be present. */
    private function text(DOMXPath $xpath, string $path): string
    {
        $text = trim((string) ($this->find($xpath, $path)[0] ?? null)?->nodeValue);
        if ($text === '') {
            throw new RuntimeException("Missing value: $path");
        }

        return $text;
    }

    /**
     * Searches from the given element, or from the object itself.
     *
     * @return list<DOMNode>
     */
    private function find(DOMXPath $xpath, string $path, ?DOMNode $from = null): array
    {
        $nodes = $xpath->query($path, $from ?? $xpath->document->documentElement);

        return $nodes === false ? [] : array_values(array_filter(
            iterator_to_array($nodes),
            fn ($node) => $node instanceof DOMNode,
        ));
    }
}
