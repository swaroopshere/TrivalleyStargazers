# Static content parity check - December 31, 2026

Compared 33 retained production FTP static pages with their PHP replacements and latest main through `1ac5c30`, including document links. Historical, test and backup files are not current content.

The hosted Del Valle public guide and unlisted notification PDF match the approved October 2026 files byte for byte. The new HTML also summarizes adult membership, orientation and identification, coordinator co-signature, carrying the permit, membership-lapse expiry, and notification/Red Flag requirements. The full four-page guide retains its section links, maps and contact links. Current holders are directed to the coordinator for notification details. Public pages do not expose the notification URL or EBRPD notification mailboxes.

The static membership page linked the September 2022 privacy policy; the new site used the older privacy.pdf. Publish the approved September 2022 file unchanged at pdfs/privacy-policy-september-2022.pdf and update the active privacy document record in both databases. Fallback links and the content manifest now use this path. Existing files and other document records are preserved.

Restored the evergreen board-meeting schedule/eligibility, direct home-page privacy link, and merchandise ordering details. Expired meetings and the August/September 2019 calendar remain replaced by current data. The payment receipt remains conditional on applicant=true.

Validation covers PHP syntax, existing publishing/content-sync regression checks, document hashes, public/legacy Del Valle links and noindex headers. The notification PDF remains unlisted as requested. It is not blocked in robots.txt, so crawlers can read its noindex response header.
