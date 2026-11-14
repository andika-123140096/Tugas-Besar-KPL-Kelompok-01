<?php

/** Nginx supplies REMOTE_ADDR over FastCGI; client forwarding headers are untrusted. */
return ['proxies' => []];
