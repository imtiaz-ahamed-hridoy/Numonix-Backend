# Postmark DNS & Deliverability Setup

To ensure emails land in users' inboxes (not spam) and to comply with modern email standards (DMARC/DKIM/SPF), you must configure your domain's DNS records before going live with Postmark.

## 1. Verify Domain in Postmark

1. Log into your Postmark account.
2. Go to **Sender Signatures**.
3. Add your domain (`numonix.app`).

## 2. Add DKIM Record
Postmark will provide a DKIM record. It looks like this:
- **Type**: `TXT`
- **Hostname**: `pm._domainkey.numonix.app` (or similar)
- **Value**: `k=rsa; p=...` (copy from Postmark)

## 3. Add Return-Path Record
This ensures bounce processing works correctly and aligns the return-path domain with the From domain.
- **Type**: `CNAME`
- **Hostname**: `pm-bounces.numonix.app`
- **Value**: `pm.mtasv.net`

## 4. DMARC Setup
To pass strict email filtering (required by Gmail and Yahoo):
- **Type**: `TXT`
- **Hostname**: `_dmarc.numonix.app`
- **Value**: `v=DMARC1; p=none; rua=mailto:dmarc-reports@numonix.app;`
*(You can change `p=none` to `p=quarantine` or `p=reject` later once you confirm legitimate emails are not failing).*

## 5. Verify Configuration
After adding these records to your DNS provider (e.g., Cloudflare, GoDaddy, Route53), go back to Postmark and click **Verify**. It may take a few minutes to a few hours for DNS changes to propagate.

Once verified, your transactional emails (welcome, receipts, trial reminders) will be authenticated and have a much higher inbox placement rate.
