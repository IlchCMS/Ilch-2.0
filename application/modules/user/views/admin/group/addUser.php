<?php
/**
 * JSON response for the AJAX add-users-to-group request of the group treat page.
 * {ok: bool, count: int, added: int}
 */
echo json_encode($this->get('data'));
