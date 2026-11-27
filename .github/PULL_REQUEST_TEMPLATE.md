## Summary

- What does this PR change and why?

## Checks

- [ ] `find . -name '*.php' -print0 | xargs -0 -n1 php -l` passes
- [ ] `node --check assets/admin.js` passes
- [ ] `node --check assets/estro-consent.js` passes
- [ ] `php tests/run.php` passes
- [ ] Tested on desktop and mobile viewports (banner, native `<dialog>`, reopen button, Consent Mode v2)
