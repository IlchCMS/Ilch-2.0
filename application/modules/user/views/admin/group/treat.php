<?php

use Modules\User\Models\Group;

/** @var Group|null $group */
$group = $this->get('group');
/** @var \Modules\User\Models\User[] $groupUsers Paged list of the group's members (id + name only). */
$groupUsers = $this->get('groupUsers');
/** @var int $groupUserCount Total number of members of the group. */
$groupUserCount = $this->get('groupUserCount');
/** @var \Ilch\Pagination $groupUserPagination */
$groupUserPagination = $this->get('groupUserPagination');
/** @var string $groupUserFilter Unescaped filter as entered in the member filter form. */
$groupUserFilter = $this->get('groupUserFilter');

if ($group !== null && $group->getId()) {
    $fieldsetLegend = $this->getTrans('editGroup');
} else {
    $fieldsetLegend = $this->getTrans('addGroup');
}
?>

<style>
    #search_results .search_user_row {
        cursor: pointer;
    }

    #search_results_wrapper {
        max-height: 420px;
        overflow-y: auto;
    }

    #user_search_count,
    #member_status {
        color: #6c757d;
        font-size: .85rem;
    }

    /* Keep the badge from inflating the heading's line box: with the
       default line-height it is taller than the 1rem heading text and
       would push the right column's field and table down. */
    #member_count {
        line-height: 1;
        padding: .1em .4em;
    }
</style>

<h1><?=$fieldsetLegend ?></h1>
<form action="<?=$this->getUrl(['module' => 'user', 'controller' => 'group', 'action' => 'save']) ?>" method="POST" id="groupForm">
    <?=$this->getTokenField() ?>
    <input type="hidden"
           name="group[id]"
           value="<?=$group !== null ? $group->getId() : 0 ?>" />
    <div class="row mb-3">
        <label for="groupName" class="col-xl-3 col-form-label">
            <?=$this->getTrans('groupName') ?>
        </label>
        <div class="col-xl-9">
            <input type="text"
                   class="form-control required"
                   id="groupName"
                   name="group[name]"
                   placeholder="<?=$this->getTrans('groupName') ?>"
                   value="<?=$group !== null ? $this->escape($group->getName()) : '' ?>" />
        </div>
    </div>
    <?=$this->getSaveBar() ?>
</form>

<?php if ($group !== null) : ?>
    <div class="row">
        <div class="col-xl-5">
            <h6><?=$this->getTrans('users') ?></h6>
            <div class="input-group input-group-sm mb-1">
                <input type="text"
                       class="form-control"
                       id="user_search"
                       placeholder="<?=$this->getTrans('searchUsers') ?>" />
                <button type="button" id="user_search_btn" class="btn btn-outline-secondary" title="<?=$this->getTrans('searchUsers') ?>">
                    <span class="fa-solid fa-magnifying-glass"></span>
                </button>
            </div>
            <div id="user_search_count" class="mb-1"></div>
            <div class="table-responsive" id="search_results_wrapper">
                <table class="table table-hover table-striped" id="user_search_table">
                    <thead>
                        <tr>
                            <th class="icon_width"></th>
                            <th><?=$this->getTrans('userName') ?></th>
                        </tr>
                    </thead>
                    <tbody id="search_results">
                        <tr>
                            <td colspan="2"><?=$this->getTrans('noUsersFound') ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="mt-2">
                <button type="button" id="add_selected_btn" class="btn btn-secondary btn-sm" title="<?=$this->getTrans('addUserToGroup') ?>" disabled>
                    <?=$this->getTrans('addSelectedUsers') ?>
                </button>
            </div>
        </div>
        <div class="col-xl-7">
            <h6>
                <?=$this->getTrans('assignedUsers') ?>
                <span class="badge bg-secondary" id="member_count"><?=$groupUserCount ?></span>
            </h6>
            <form action="<?=$this->getUrl(['module' => 'user', 'controller' => 'group', 'action' => 'treat', 'id' => $group->getId()]) ?>"
                  method="POST" id="member_filter_form" class="mb-1">
                <?=$this->getTokenField() ?>
                <div class="input-group input-group-sm">
                    <input type="text"
                           class="form-control"
                           name="filter"
                           value="<?=$this->escape($groupUserFilter) ?>"
                           placeholder="<?=$this->getTrans('searchMembers') ?>" />
                    <button type="submit" class="btn btn-outline-secondary" title="<?=$this->getTrans('searchMembers') ?>">
                        <span class="fa-solid fa-magnifying-glass"></span>
                    </button>
                </div>
            </form>
            <div id="member_status" class="mb-1"></div>
            <div class="table-responsive">
                <table class="table table-hover table-striped" id="member_table">
                    <thead>
                        <tr>
                            <th><?=$this->getTrans('userName') ?></th>
                            <th class="icon_width"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($groupUsers)) : ?>
                            <tr>
                                <td colspan="2"><?=$this->getTrans('noUsersFound') ?></td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($groupUsers as $user) : ?>
                                <tr data-id="<?=$user->getId() ?>">
                                    <td><?=$this->escape($user->getName()) ?></td>
                                    <td class="text-end">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger remove_user_btn"
                                                title="<?=$this->getTrans('removeUserFromGroup') ?>">
                                            <span class="fa-solid fa-xmark"></span>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php
            $memberPaginationUrl = [
                'module' => 'user',
                'controller' => 'group',
                'action' => 'treat',
                'id' => $group->getId(),
            ];
            if ($groupUserFilter !== '') {
                $memberPaginationUrl['filter'] = urlencode($groupUserFilter);
            }
            ?>
            <?=$groupUserPagination->getHtml($this, $memberPaginationUrl) ?>
        </div>
    </div>
<?php else : ?>
    <div class="alert alert-info">
        <?=$this->getTrans('saveGroupFirst') ?>
    </div>
<?php endif; ?>

<script>
    $('#groupForm').validate();

    <?php if ($group !== null) : ?>
        $(function () {
            const groupId = <?= $group->getId() ?>;
            const csrfToken = $('#groupForm input[name="ilch_token"]').val();
            const searchUrl = "<?= $this->getUrl(['module' => 'user', 'controller' => 'group', 'action' => 'searchUsers', 'id' => $group->getId()]) ?>";
            const addUserUrl = "<?= $this->getUrl(['module' => 'user', 'controller' => 'group', 'action' => 'addUser']) ?>";
            const removeUserUrl = "<?= $this->getUrl(['module' => 'user', 'controller' => 'group', 'action' => 'removeUser']) ?>";
            const treatUrl = "<?= $this->getUrl(['module' => 'user', 'controller' => 'group', 'action' => 'treat', 'id' => $group->getId()]) ?>";
            const currentFilter = <?= json_encode($groupUserFilter) ?>;
            const currentPage = <?= $groupUserPagination->getPage() ?>;
            const rowsPerPage = <?= $groupUserPagination->getRowsPerPage() ?>;
            const addSelectedUsers = <?= json_encode($this->getTrans('addSelectedUsers')) ?>;
            const userAddedToGroup = <?= json_encode($this->getTrans('userAddedToGroup')) ?>;
            const usersAddedToGroup = <?= json_encode($this->getTrans('usersAddedToGroup')) ?>;
            const userRemovedFromGroup = <?= json_encode($this->getTrans('userRemovedFromGroup')) ?>;
            const noUsersFound = <?= json_encode($this->getTrans('noUsersFound')) ?>;
            const showingOf = <?= json_encode($this->getTrans('showingOf')) ?>;

            let searchRequest = null;
            let searchTimer = null;
            let statusTimer = null;

            function escapeHtml(text) {
                return String(text)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function showStatus(message) {
                $('#member_status').text(message);
                if (statusTimer) {
                    clearTimeout(statusTimer);
                }
                statusTimer = setTimeout(function () {
                    $('#member_status').text('');
                }, 4000);
            }

            function updateMemberCount(count) {
                $('#member_count').text(count);
            }

            function updateSearchCount(shown, total) {
                // "Nothing found" is shown as the empty table row; here we
                // only report the "showing x of y" truncation.
                if (shown < total) {
                    $('#user_search_count').text(showingOf.replace('%1', shown).replace('%2', total));
                } else {
                    $('#user_search_count').text('');
                }
            }

            function renderSearchResults(users) {
                const $tbody = $('#search_results').empty();
                if (users.length === 0) {
                    $tbody.append('<tr><td colspan="2">' + escapeHtml(noUsersFound) + '</td></tr>');
                } else {
                    $.each(users, function (_, user) {
                        $tbody.append(
                            $('<tr class="search_user_row"></tr>')
                                .attr('data-id', String(user.id))
                                .append($('<td></td>').append($('<input type="checkbox" class="search_user_check" />')))
                                .append($('<td></td>').text(user.name))
                        );
                    });
                }
                updateSelectedCount();
            }

            function getSelectedIds() {
                return $.map($('#search_results .search_user_check:checked'), function (checkbox) {
                    return $(checkbox).closest('.search_user_row').data('id');
                });
            }

            function updateSelectedCount() {
                const count = getSelectedIds().length;
                $('#add_selected_btn').prop('disabled', count === 0).text(addSelectedUsers.replace('%1', count));
            }

            function searchUsers(query) {
                if (searchRequest) {
                    searchRequest.abort(); // stale response from fast typing
                }

                // Ilch 2 reads parameters from the URL path:
                // index.php/admin/user/group/searchUsers/id/<groupId>/query/<value>
                const url = query === ''
                    ? searchUrl
                    : searchUrl + '/query/' + encodeURIComponent(query);

                searchRequest = $.getJSON(url, function (data) {
                    const users = data.users || [];
                    renderSearchResults(users);
                    updateSearchCount(users.length, data.total || 0);
                });
            }

            function addUser(userIds) {
                $.post(addUserUrl, {
                    ilch_token: csrfToken,
                    group_id: groupId,
                    users: userIds
                }, function (data) {
                    if (data && data.ok) {
                        updateMemberCount(data.count);
                        $.each(userIds, function (_, id) {
                            $('#search_results .search_user_row[data-id="' + String(id) + '"]').remove();
                        });
                        showStatus(data.added === 1
                            ? userAddedToGroup
                            : usersAddedToGroup.replace('%1', data.added));
                        updateSelectedCount();
                    } else {
                        showStatus(data && data.error ? data.error : '');
                        updateSelectedCount();
                    }
                });
            }

            // The search icon runs the search immediately.
            $('#user_search_btn').on('click', function () {
                if (searchTimer) {
                    clearTimeout(searchTimer);
                    searchTimer = null;
                }
                searchUsers($('#user_search').val());
            });

            // Enter in the search field must not submit anything;
            // it just runs the (possibly debounced) search immediately.
            $('#user_search').on('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    if (searchTimer) {
                        clearTimeout(searchTimer);
                        searchTimer = null;
                    }
                    searchUsers(this.value);
                }
            });

            $('#user_search').on('input', function () {
                const value = this.value;
                if (searchTimer) {
                    clearTimeout(searchTimer);
                }
                searchTimer = setTimeout(function () {
                    searchTimer = null;
                    searchUsers(value);
                }, 250);
            });

            $('#search_results').on('change', '.search_user_check', function () {
                updateSelectedCount();
            });

            // Bulk add of all checked users (max 50 per request, enforced
            // both here and in the controller).
            $('#add_selected_btn').on('click', function () {
                const userIds = getSelectedIds();
                if (userIds.length === 0) {
                    return;
                }
                $(this).prop('disabled', true);
                addUser(userIds);
            });

            // Double-click on a search result adds the single user right away.
            $('#search_results').on('dblclick', '.search_user_row', function () {
                const userId = String($(this).data('id'));
                addUser([userId]);
            });

            // Single-row removal. If this empties the current page while the
            // group still has members, reload the clamped previous page.
            $('#member_table').on('click', '.remove_user_btn', function () {
                const $row = $(this).closest('tr');
                const userId = String($row.data('id'));

                $.post(removeUserUrl, {
                    ilch_token: csrfToken,
                    group_id: groupId,
                    user_id: userId
                }, function (data) {
                    if (data && data.ok) {
                        updateMemberCount(data.count);
                        $row.remove();
                        showStatus(userRemovedFromGroup);

                        if ($('#member_table tbody tr').length === 0) {
                            if (data.count > 0) {
                                const lastPage = Math.max(1, Math.ceil(data.count / rowsPerPage));
                                const targetPage = Math.min(currentPage, lastPage);
                                let url = treatUrl + '/page/' + targetPage;
                                if (currentFilter !== '') {
                                    url += '/filter/' + encodeURIComponent(currentFilter);
                                }
                                window.location = url;
                            } else {
                                $('#member_table tbody')
                                    .html('<tr><td colspan="2">' + escapeHtml(noUsersFound) + '</td></tr>');
                            }
                        }
                    } else {
                        showStatus(data && data.error ? data.error : '');
                    }
                });
            });

            // Initial load: first 50 users, same first impression as before.
            searchUsers('');
        });
    <?php endif; ?>
</script>
