=== Shaban OTP Verify ===
Contributors: sitebyshaban
Tags: otp, phone verification, sms, firebase, elementor
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Stop fake leads: visitors confirm their phone number with an SMS one-time code before your form is submitted.

== Description ==

Visitors confirm their phone number with a one-time code (OTP) before a form goes through. The check runs on your server, so it cannot be skipped from the browser.

* SMS codes through Firebase Phone Auth (your own Firebase project).
* Works with Elementor Pro / PRO Elements forms and Contact Form 7.
* Switch OTP on per form; other forms are untouched.
* Your server re-checks Google's signed token and each verification works for one submission only.
* Country code picker, verification logs, built-in setup guide, translation-ready.

Shaban OTP Verify Pro (sold separately) adds WooCommerce checkout, registration and OTP login; WPForms, Fluent Forms, Gravity Forms, Forminator, Formidable Forms and Ninja Forms; the Message Central, MSG91, Twilio and WhatsApp Cloud API providers with a backup provider; CSV export of the logs; and license-based updates and support.

== External services ==

When a visitor asks for a code, the phone number is sent to Google Firebase Authentication from the visitor's browser, using the Firebase project you enter in Settings. Firebase terms: https://firebase.google.com/terms , privacy: https://policies.google.com/privacy . Firebase may show a Google reCAPTCHA check to block bots.

The plugin also downloads Google's public signing certificates from https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com to check that each Firebase sign-in is genuine.

Firebase's own client library is bundled in assets/vendor (Apache-2.0): firebase-app-compat.js and firebase-auth-compat.js, version 10.12.2. They are the unmodified compat builds from the official npm package `firebase@10.12.2` (https://www.npmjs.com/package/firebase/v/10.12.2). Source code: https://github.com/firebase/firebase-js-sdk/tree/firebase%4010.12.2

Firebase sends the SMS directly from the visitor's browser, so this plugin cannot limit how many codes are sent. To control cost, set a budget alert in Google Cloud and allow only the countries you serve under Firebase Authentication > Settings > SMS region policy.

== Installation ==

1. Upload the plugin and activate it.
2. OTP Verify > Settings: paste your Firebase web app keys.
3. OTP Verify > Forms: switch on the forms to protect.
4. OTP Verify > Setup Guide has step-by-step instructions.

== Frequently Asked Questions ==

= Does the plugin limit how many SMS are sent? =

No. Firebase sends the code straight from the visitor's browser, so limits must be set in your Firebase and Google Cloud project (budget alert and SMS region policy). Shaban OTP Verify Pro adds server-side providers with per-number and daily limits.

= Does Firebase cost money? =

Firebase gives a small number of free SMS per day for testing. For real customers it needs the Blaze (pay-as-you-go) plan; Google bills you directly per SMS.

== Screenshots ==

1. Settings: choose the provider and enter your Firebase project details.
2. Forms: switch OTP on for individual Contact Form 7 forms.
3. A "Verify Number" button next to the phone field on the front end.

== Changelog ==

= 1.0.0 =
* First release.
