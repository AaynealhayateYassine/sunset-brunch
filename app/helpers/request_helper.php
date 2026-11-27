<?php

// Visitor IP. Only REMOTE_ADDR is used: X-Forwarded-For can be faked by anyone
// (behind a trusted proxy / CDN this would need to read the proxy's header instead).
function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}
