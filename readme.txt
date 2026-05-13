=== Postal Server ===
Contributors: goonline.ma
Tags: email, smtp, postal server, mail delivery, logging
Requires at least: 5.7
Tested up to: 6.5
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Brought to you by **Go Online** — crafting high-performance web solutions that help businesses grow.

* 🌐 Website: [https://goonline.ma](https://goonline.ma)
* ✉️ Email: [hello@goonline.ma](mailto:hello@goonline.ma)

This plugin is **open source** and proudly hosted on [GitHub](https://github.com/goonline-ma/postalserver-wp). We welcome contributions, feedback, and stars! ⭐

Send all WordPress emails through your Postal Server instance via its HTTP API. Features a setup wizard, detailed mail logs, and an analytics dashboard.

== Description ==

**Postal Server** for WordPress allows you to seamlessly route all your outgoing WordPress emails through your self-hosted [Postal](https://docs.postalserver.io/) mail delivery platform using its fast and reliable HTTP API (bypassing slow SMTP protocols).

Designed with a premium, modern interface, this plugin gives you complete visibility into your site's mail activity.

### Features
* **HTTP API Integration**: Uses Postal's native JSON API for reliable, fast delivery.
* **Setup Wizard**: A guided 5-step wizard to configure and verify your connection in minutes.
* **Connection Testing**: Validate your server URL and API key with a built-in testing tool.
* **Detailed Mail Logs**: Every email sent by WordPress is logged. View status (Sent, Delivered, Failed, Bounced), headers, and full API responses.
* **Analytics Dashboard**: Monitor your success rate, view a 30-day activity chart, and track daily totals.
* **Log Management**: Automatically clean up old logs, filter by status or date, and export to CSV.
* **Seamless Override**: Uses the `pre_wp_mail` filter to intercept mail without breaking plugins like WooCommerce or Contact Form 7.

== Installation ==

1. Upload the `postalserver-wp` folder to the `/wp-content/plugins/` directory, or install via the WordPress plugin dashboard.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. You will be automatically redirected to the Setup Wizard.
4. Provide your **Postal Server URL** and your server-level **API Key**.
5. Complete the setup wizard to verify your connection and set a default sender.

== Frequently Asked Questions ==

= Where do I find my API key? =
Log into your Postal web interface. Select your mail server, navigate to **Credentials**, and create a new API Credential. Use this key in the plugin settings.

= Does this use SMTP? =
No. This plugin communicates directly with the Postal HTTP API (`/api/v1/send/message`), which is generally faster and more reliable than SMTP.

= What happens if the API fails? =
If the API returns an error or is unreachable, the plugin will log the error details in the **Mail Logs** section and return `false` to whatever WordPress function triggered the email, mimicking standard `wp_mail()` behavior.

= How long are logs kept? =
By default, logs are kept for 30 days. You can change this retention period (or disable logging entirely) in the plugin Settings.

== Screenshots ==

1. **Dashboard**: View your overall sending statistics and a 30-day activity chart.
2. **Mail Logs**: Browse, search, filter, and export a complete history of all emails sent from your site.
3. **Setup Wizard**: Easy step-by-step configuration.

== Changelog ==

= 1.0.1 =
* Tweak: Fixed text color visibility on light backgrounds for the Mail Logs table and Settings page.

= 1.0.0 =
* Initial release.
