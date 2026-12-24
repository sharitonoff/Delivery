# Security policy

The current stable 4.1.x line receives security fixes.

Report suspected vulnerabilities privately through [GitHub private vulnerability reporting](https://github.com/sharitonoff/Delivery/security/advisories/new) when enabled, or contact the maintainer using the address in composer.json. Do not disclose real tracking numbers, credentials or customer data. Include a minimal synthetic reproduction and the affected PHP/library version.

The library matches patterns locally and does not request shipment data. Treat custom regular expressions as trusted application code only. Lower PCRE limits and input length limits reduce computational risk but are not a complete sandbox or a wall-clock timeout. The library must not be used to establish shipment ownership or authenticity from a checksum.
