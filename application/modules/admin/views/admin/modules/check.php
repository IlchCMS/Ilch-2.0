<?php
/**
 * JSON response for the "Check now" AJAX call from the admin start page.
 * {"update": "fresh|ok|failed", "ms": <int>}
 */
echo json_encode(['update' => $this->get('update'), 'ms' => $this->get('ms')]);
