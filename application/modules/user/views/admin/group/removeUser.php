<?php
/**
 * JSON response for the AJAX remove-user-from-group request of the group treat page.
 * {ok: bool, count: int} or {ok: bool, error: string}
 */
echo json_encode($this->get('data'));
