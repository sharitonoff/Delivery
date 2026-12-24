# Upgrading to 4.1.0

- PHP 8.2+ is still required. Applications on older PHP must stay on a compatible older release.
- When replacing a previous source checkout, replace the whole `src/` directory instead of overlaying it; old class files have moved. Back up any local changes before replacing.
- The facade remains `Webjob\Delivery`, and the old root `delivery.class.php` includes the facade. Copy the full source directory for manual installation.
- All existing carrier codes, legacy regexes, ordering, and default JSON shape are preserved. Enhanced rules and scoring are opt-in for existing methods.
- Existing `Webjob\Data\...`, `Webjob\Enums\...`, and other former class names are compatibility aliases to the isolated `Webjob\Delivery\...` names, unless the old name is already defined by another package. Migrate new code to the canonical names. `instanceof` and existing typed arguments work under aliases, but exact `get_class()` / Reflection names and PHP native serialized class identifiers change. Do not rely on native serialization of DTOs across releases; use the documented arrays/JSON.
- If you subclass the facade and override `getInfo`, `getCarriers`, `detect`, `detectBest`, or `detectBatch`, use the current compatible method signatures, including new optional parameters.
- Very long input (more than 16,384 bytes or 1,024 normalized ASCII characters) is rejected. Complex custom regexes may return no match when resource limits are exceeded.
- The checksum code `s10` selects the UPU scheme, including when a legacy app has a custom carrier with the same code. Prefer a different custom code to avoid ambiguity.
- For synchronous temporary custom registrations use `withCustomCarriers()`; it restores state under exceptions. It does not isolate parallel coroutines or asynchronous jobs in one PHP process.
- Detailed enhanced results add `reasons` (an additive key); the old compact JSON does not change.

See README for the options API, checksums and streaming.
