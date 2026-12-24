<?php

declare(strict_types=1);

// Additional formats enabled only for enhanced detection; historical patterns remain unchanged.
return [
    'ups' => ['/^T([0-9]{10})$/iu'],
    'usps' => ['/^9[23]([0-9]{20})$/iu', '/^9[23]([0-9]{24})$/iu'],
    'fedex' => ['/^([0-9]{12})$/iu'],
    'canadapost' => ['/^([0-9]{16})$/iu'],
    'dpd' => ['/^([0-9]{14})$/iu'],
    // Repair the legacy literal B-IK-Z alternative without changing 4.0 behavior.
    'hkpost' => ['/^Z[B-IK-Z]([0-9]{9})HK$/iu'],
];
