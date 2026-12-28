Extension "Mosparo" for Contao Open Source CMS
======================

Functionnalities
-------------------
 * Add a new Form Widget to integrate Mosparo captcha system.

 **Mosparo** uses a proof-of-work (POW) mechanism to protect your forms from spam and abuse. You can self-host your own **Mosparo**, it does not use cookies nor fingerprinting, does not track users, and is **fully compliant** with **GDPR**.

[Visit https://mosparo.io](https://mosparo.io)
[Check the documentation https://documentation.mosparo.io](https://documentation.mosparo.io)

System requirements
-------------------

 * PHP 7.4 or higher
 * Contao 4.9
 * Contao 4.13
 * Contao 5.3 to 5.7

Installation
------------

Clone the extension from Packagist (Contao 4/5 - Manager Edition) or directly from Composer
You can install the package via composer:

```bash
composer require webexmachina/contao-mosparo-widget-bundle
```

## Configuration and usage

**Important!** When installed, you have to set somes vars in your `config/config.yaml`.
All these keys can be found in your `Project settings` in the blocks titled `Connection details` and `API keys`.

```yaml
wem_mosparo:
    host: 'https://domain.tld' # required
    uuid: 'Project UUID' # required
    public_key: 'Project Public Key' # required
    private_key: 'Project Private Key' # required
```

| key                | default value | info                                                                                                                                                                                                                      | Required |
|--------------------|:--------------|------------------------------------------------------------------------------------------------------------------------------------|:-----|
| `host`             | `''`          | Enter the hostname of your Mosparo server. Only put the hostname you access your Mosparo installation, like: `https://domain.tld`  | yes  |                                                                                                                                                      | **yes**  |
| `uuid`             | `''`          | Project UUIDv4 like `b8184c5e-39ca-49c7-8f0c-1a8031df8cea`                                                                         | yes  |                                                                                                 | no       |
| `public_key`       | `''`          | Project Public API Key                                                                                                                 | yes  |
| `private_key`      | `''`          | Project Private API key                                                                                                                | yes  |

### Form field settings

Add a `Mosparo Captcha` field to your form. Its settings:

| Setting | Info |
|---------|------|
| Invisible mode | Hides the Mosparo box: the form is checked when it is submitted. |
| Language | Language of the box, e.g. `fr` or `fr_FR`. Empty: the page language is used. |
| Custom messages | Replace the box texts. Keys: `label`, `accessibilityCheckingData`, `accessibilityDataValid`, `accessibilityProtectedBy`, `errorGotNoToken`, `errorInternalError`, `errorNoSubmitTokenAvailable`, `errorSpamDetected`, `errorLockedOut` (`%datetime%`), `errorDelay` (`%seconds%`), `hpLeaveEmpty`. |
| Multi-step form | The form is split into several pages (e.g. with a multi-step form extension): add a Mosparo field on each step and check `Last step` on the last one. The data of each step is kept in the session and the whole submission is verified on the last step. |

### Verified and ignored fields

On submission, the bundle checks that Mosparo validated the submission **and** that every filled text field (`text`, `textarea`) was verified, as recommended by the [Mosparo documentation](https://documentation.mosparo.io/docs/integration/bypass_protection).

As the Mosparo frontend does, these fields are not sent to Mosparo: password, file upload, hidden, checkbox, radio and submit fields, the Contao hidden inputs (`FORM_SUBMIT`, `REQUEST_TOKEN`, `MAX_FILE_SIZE`), and any field with the CSS class `mosparo__ignored-field`.

### Content Security Policy

The bundle uses no inline script. When the page sends a Content Security Policy (Contao 5.3+), the Mosparo host is added to `script-src`, `style-src`, `connect-src` and `img-src`. With a CSP set elsewhere (server, other bundle), allow your Mosparo host in these directives yourself.

### Errors

Mosparo failures (server unreachable, API errors) are logged as errors in the Contao system log; the form is then refused. Rejected submissions are logged as info.

Documentation
-------------

 * [Changelog][1]
 * [Git repository][2]
 * [Mosparo website](https://mosparo.io)
 * [Mosparo documentation](https://documentation.mosparo.io)

License
-------

This extension is licensed under the terms of the LGPL-3.0+. The full license text is available in the main folder.


Getting support
---------------

Visit the [support page][3] to submit an issue or just get in touch :)


Installing from Git
-------------------

You can get the extension with this repository URL : [Github][2]

[1]: CHANGELOG.md
[2]: https://github.com/Web-Ex-Machina/contao-mosparo-widget-bundle
[3]: https://www.webexmachina.fr/