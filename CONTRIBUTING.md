# Contributing to the Letopis Laravel SDK

Thanks for your interest! A few ground rules:

- **DCO**: every commit must be signed off (`git commit -s`), certifying
  the [Developer Certificate of Origin](https://developercertificate.org/).
- **Before pushing**: `composer test` must pass.
- Significant changes (new resources, breaking API shape changes) deserve
  an issue first — this SDK mirrors the [Letopis core API](https://github.com/max-trifonov/letopis),
  so behavior should stay in sync with the server contract.

Project layout: `src/LetopisManager` is the entry point bound to the
`Letopis` facade; `src/Pending*` are fluent builders for ingest/batch/
activity calls; `src/Resources` wrap admin endpoints; `src/Testing/FakeLetopis`
is the in-memory test double consumers should use instead of hitting a
real server in their own test suites.

By participating in this project you agree to abide by the
[Code of Conduct](CODE_OF_CONDUCT.md). Found a security issue? See
[SECURITY.md](SECURITY.md) instead of opening a public issue.
