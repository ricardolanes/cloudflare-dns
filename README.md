# cloudflare-dns

Simple DDNS updater for Cloudflare: call it from a router or DDNS client whenever
your WAN IP changes, and it updates the given A record(s) via the Cloudflare API.

## Usage

```
https://your-domain/cloudflare_dns.php?ip=__MYIP__&host=__HOSTNAME__
```

- `ip` — the new public IP to set on the A record(s).
- `host` — one or more fully-qualified hostnames, comma-separated
  (e.g. `host=vpn.example.com,dvr.example.com`).

The endpoint is protected by HTTP Basic Auth.

## Setup

1. Copy `.env.example` to `.env` and fill in real values:
   - `CF_BASIC_AUTH_USER` / `CF_BASIC_AUTH_PASS` — credentials required to call the endpoint.
   - `CLOUDFLARE_API_EMAIL` / `CLOUDFLARE_API_TOKEN` — from https://dash.cloudflare.com/profile/api-tokens.
2. Deploy `cloudflare_dns.php` and `env.php` together on a PHP host.
3. Point your router/DDNS client at the URL above with your own IP/hostname placeholders.
