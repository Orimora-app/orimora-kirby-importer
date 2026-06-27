<?php

declare(strict_types=1);

// The unit tests exercise only the PURE classes (response parsing, mapping
// resolution, normalization) — no Kirby runtime. We require those source files
// directly so the suite runs with or without a Composer autoloader. The `use`
// statements for Kirby classes inside them are lazy: nothing here instantiates
// the HTTP client or touches the filesystem/`kirby()`.
$src = __DIR__ . '/../src/';

require_once $src . 'OrimoraException.php';
require_once $src . 'OrimoraClient.php';
require_once $src . 'Mapping.php';
require_once $src . 'MappingStore.php';
require_once $src . 'Mermaid.php';
require_once $src . 'ConnectionStore.php';
require_once $src . 'ImageImporter.php';
require_once $src . 'PageUpserter.php';
