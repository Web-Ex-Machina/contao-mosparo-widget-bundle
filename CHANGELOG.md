Extension "Mosparo" for Contao Open Source CMS
========

**Unreleased**
* Add Contao 4.9 compatibility
* Allow PHP 8.0 and 8.1 (constraint was `^7.4||^8.2`)
* Remove PHP 8-only syntax so the bundle really runs on PHP 7.4
* Fix captcha not loading when the same form is rendered several times on a page or injected after page load (e.g. in a modal)
* Fix captcha boxes sharing the same id when Contao reuses the same rendered form (e.g. identical `{{insert_form}}` tags): ids are now generated client-side

**1.0.0 - 2026-05-15**
* Bundle creation
* Add essential integration of Masporo API