<?php

declare(strict_types=1);

namespace App\Http;

use PDO;

/** Shows that every part of the setup works. The map replaces this page in step 5. */
final readonly class StatusController
{
    public function __construct(private PDO $database)
    {
    }

    public function show(): Response
    {
        $versions = [
            'PHP' => PHP_VERSION,
            'PostgreSQL' => $this->fetchText('SHOW server_version'),
            'PostGIS' => $this->fetchText('SELECT PostGIS_Lib_Version()'),
        ];

        $rows = '';
        foreach ($versions as $name => $version) {
            $rows .= sprintf('<tr><th>%s</th><td>%s</td></tr>', $name, htmlspecialchars($version));
        }

        return new Response(<<<HTML
            <!doctype html>
            <html lang="en">
            <head><meta charset="utf-8"><title>Parcel map</title></head>
            <body>
            <h1>The skeleton works</h1>
            <table>$rows</table>
            </body>
            </html>
            HTML);
    }

    private function fetchText(string $sql): string
    {
        $statement = $this->database->query($sql);

        return $statement === false ? 'unknown' : (string) $statement->fetchColumn();
    }
}
