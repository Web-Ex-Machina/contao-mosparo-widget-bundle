Extension "Mosparo" for Contao Open Source CMS
========

**1.2.0 - 2026-12-29**
* Add Contao 5.7 compatibility (installed and analysed against Contao 5.7 / Symfony 7.4)
* Check that every text field of the form was verified by Mosparo (bypass protection): a valid submission is no longer enough
* Exclude the fields Mosparo ignores (password, file, hidden, checkbox, radio, submit, Contao hidden inputs, fields with the `mosparo__ignored-field` class) from the data sent to the API
* Add back end settings on the Mosparo field: invisible mode, language (defaults to the page language), custom messages
* Add support for multi-step forms (a Mosparo field on each step, the last one verifies the whole submission)
* Content Security Policy: no more inline script (the boxes are initialized by `bundles/mosparo/mosparo-init.js`), and the Mosparo host is added to the page CSP when Contao sends one (Contao 5.3+)
* Log Mosparo failures (unreachable server, API error) as errors, and rejected submissions as info
* Load the project stylesheet (`/resources/<uuid>.css`) instead of the generic one, so the design set in Mosparo applies
* Add English translations and clearer error messages

**1.1.2 - 2026-12-07**
* Fix captcha boxes sharing the same id when Contao reuses the same rendered form (e.g. identical `{{insert_form}}` tags): ids are now generated client-side

**1.1.1 - 2026-12-07**
* Fix captcha not loading when the same form is rendered several times on a page or injected after page load (e.g. in a modal)

**1.1.0 - 2026-12-07**
* Add Contao 4.9 compatibility
* Allow PHP 8.0 and 8.1 (constraint was `^7.4||^8.2`)
* Remove PHP 8-only syntax so the bundle really runs on PHP 7.4

**1.0.0 - 2026-05-15**
* Bundle creation
* Add essential integration of Masporo API