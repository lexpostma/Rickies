<img src="public_html/images/rickies-trophy-noshadow.png" alt="Rickies trophy" width="128"/>

# The Rickies

Predictions with risk, flexing, and passion.
On Connected at Relay.

[The Rickies](https://rickies.co) are a prediction draft show on the [Connected ](https://relay.fm/connected) podcast at [Relay](https://relay.fm). Every year and every Apple event, Myke Hurley, Stephen Hackett, and Federico Viticci try to predict what Apple will announce next. Over the course of the show, the hosts have relied on [The Bill of Rickies](https://thebillof.rickies.co) to keep the record straight. Some predictions are risky, some are just to flex, most are formed with passion.

## Main features

-   🏆 A complete [overview of all Rickies](https://rickies.co), including prediction shows before the official Rickies.
-   🎯 For each Rickies, all details are together in one place. Try the [latest Rickies](https://rickies.co/latest) for example.
-   🟠 [Ungraded Rickies](https://rickies.co/ungraded) are interactive so you can score live with the event before the official results are in.
-   📊 [Host leaderboard](https://rickies.co/leaderboard) with full statistics, interactive [Chairman timeline](https://rickies.co/leaderboard#timeline), Risky Picks, Flexing Power, titles and achievements for each host.
-   📜 Watch [The Bill of Rickies](https://rickies.co/billof) grow into existence with a full history of the document and theme music.
-   📱 Standalone web app, optimised for iOS devices with support for dark mode, sharing, pull-to-refresh, and safe areas.
-   🗄 Built on top of an [Airtable](https://airtable.com/invite/r/srbbQalO) database. All data and most assets and calculations come from there.
-   🔍 [Search and filter](https://rickies.co/?search=promotion) the full prediction [archive](https://rickies.co/archive), including metadata like prediction type, category, host, event and more. With search term highlighting and charts that change with the results.
-   🧲 All the official and unofficial [trophies](https://rickies.co/trophies) with the [Tricky in AR](https://rickies.co/trophies#tricky), an [interactive MagTricky](https://rickies.co/trophies#magtricky), and the cute [Ricky mascot](https://rickies.co/trophies#ricky).
-   💻 [Rickies API](https://rickies.co/api) to fetch who is the current chairmen.
-   🎄 Supports holiday specials with [The Pickies](https://rickies.co/pickies), including [The Pickies Charter](https://rickies.co/charter) with history, [Triple J Leaderboard](https://rickies.co/3j-leaderboard) with Memoji, and the [archive](https://rickies.co/3j-archive) with custom filters.

<!-- Run the same release checks on both PHP versions during the migration. -->
## PHP runtime and compatibility checks

The same website code runs on PHP 7.4 and PHP 8.5 with cURL and mbstring enabled. Set the Apache document root to `public_html` and enable the rewrite rules in `.htaccess`. Make `AIRTABLE_API` and `AIRTABLE_BASE` available to the PHP worker. The public website reads from Airtable and requires no MySQL migration.

Set `ENVIRONMENT=test` on staging and `ENVIRONMENT=production` on the live site. This controls indexing, analytics and app icons. Check the rendered archive and category filters with real records after deployment. A successful HTTP status alone can hide a PHP error on a later page of Airtable results.

Run `php tests/php85.php` once with PHP 7.4 and once with PHP 8.5 to lint all PHP files and check the client, helpers, and page rendering. The suite uses synthetic Airtable responses, requires SimpleXML for sitemap validation, and treats all PHP warnings and deprecations as failures. It does not need API credentials or network access.

## More

-   Read all [about Rickies.co](https://rickies.co/about)
-   [Changelog](Changelog.md), what’s new
-   All the [little details](Details.md) I sweated over
-   [Roadmap](Roadmap.md), what’s coming
-   [Acknowledgements](Acknowledgements.md), credits where credit’s due
-   [License](License.md)

## Referrals

Use the following referral links to give us both something extra and help support this project.

-   [Hover](https://hover.com/RPxkv2lK), get $2 off your first domain name purchase.
-   [DigitalOcean](https://m.do.co/c/c931041cf4fc), gets $100 in credit for cloud services.
-   [Airtable](https://airtable.com/invite/r/srbbQalO), the familiarity of a spreadsheet, and the power of a database.
