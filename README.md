# Shaban OTP Verify (free)

Visitors confirm their phone number with an SMS one-time code (Firebase Phone Auth) before an Elementor or Contact Form 7 form is submitted.

WordPress.org page: https://wordpress.org/plugins/shaban-otp-verify/

## Releasing an update

1. Bump `Version:` in `shaban-otp-verify.php` and `Stable tag:` in `readme.txt`, and add a changelog entry.
2. Commit and push to `main`.
3. Tag the release: `git tag 1.0.1 && git push --tags`.

The tag starts the **Deploy to WordPress.org** workflow, which publishes to the plugin's SVN repository. It needs the `SVN_USERNAME` and `SVN_PASSWORD` repository secrets.

Pushing changes to `readme.txt` or `.wordpress-org/` to `main` updates the plugin page without a new version.
