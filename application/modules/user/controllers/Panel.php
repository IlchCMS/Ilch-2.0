<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\User\Controllers;

use Ilch\Upload;
use Modules\Comment\Mappers\Comment as CommentMapper;
use Modules\User\Mappers\User as UserMapper;
use Modules\User\Models\User as UserModel;
use Modules\User\Mappers\Dialog as DialogMapper;
use Modules\User\Models\Dialog as DialogModel;
use Modules\User\Mappers\Setting as SettingMapper;
use Modules\User\Controllers\Base as BaseController;
use Modules\User\Service\Password as PasswordService;
use Modules\User\Mappers\Gallery as GalleryMapper;
use Modules\User\Models\GalleryItem as GalleryItemModel;
use Modules\User\Mappers\GalleryImage as GalleryImageMapper;
use Modules\User\Models\GalleryImage as GalleryImageModel;
use Modules\User\Mappers\Media as MediaMapper;
use Modules\User\Mappers\Friends as FriendsMapper;
use Modules\User\Mappers\Notifications as NotificationsMapper;
use Modules\User\Mappers\NotificationPermission as NotificationPermissionMapper;
use Modules\User\Models\NotificationPermission as NotificationPermissionModel;
use Ilch\Date as IlchDate;
use Ilch\Validation;
use Modules\User\Mappers\AuthToken as AuthTokenMapper;
use Modules\Statistic\Mappers\Statistic as StatisticMapper;
use Modules\User\Mappers\ProfileFieldsContent as ProfileFieldsContentMapper;
use Modules\User\Mappers\ProfileFields as ProfileFieldsMapper;
use Modules\User\Models\ProfileFieldContent as ProfileFieldContentModel;
use Modules\User\Mappers\ProfileFieldsTranslation as ProfileFieldsTranslationMapper;
use Modules\User\Mappers\AuthProvider;
use Thumb\Thumbnail;

class Panel extends BaseController
{
    /**
     * Number of messages loaded in the initial chat window.
     */
    public const DIALOG_INITIAL_WINDOW = 50;

    /**
     * Number of older messages loaded per "load older" request (scroll-up pagination).
     */
    public const DIALOG_BATCH_SIZE = 20;

    public function indexAction()
    {
        $notificationsMapper = new NotificationsMapper();
        $friendsMapper = new FriendsMapper();

        $this->getLayout()->getHmenu()
            ->add($this->getTranslator()->trans('menuPanel'), ['controller' => 'panel', 'action' => 'index', 'user' => $this->getUser()->getId()]);

        // Delete selected notifications
        if ($this->getRequest()->getPost('action') === 'delete' && $this->getRequest()->getPost('check_notifications')) {
            foreach ($this->getRequest()->getPost('check_notifications') as $notificationId) {
                $notificationsMapper->deleteNotificationById($notificationId, $this->getUser()->getId());
            }

            $this->addMessage('deleteSuccess');
            $this->redirect(['action' => 'index']);
        }

        $this->getView()->set('notifications', $notificationsMapper->getNotifications($this->getUser()->getId()));
        $this->getView()->set('openFriendRequests', $friendsMapper->getOpenFriendRequests($this->getUser()->getId()));
    }

    public function settingsAction()
    {
        $authProviderMapper = new AuthProvider();

        $this->getLayout()->getHmenu()
            ->add($this->getTranslator()->trans('menuPanel'), ['controller' => 'panel', 'action' => 'index'])
            ->add($this->getTranslator()->trans('menuSettings'), ['controller' => 'panel', 'action' => 'settings']);

        $this->getView()->set('providers', $authProviderMapper->getProviders());
    }

    public function profileAction()
    {
        $profilMapper = new UserMapper();

        $this->getLayout()->getHmenu()
            ->add($this->getTranslator()->trans('menuPanel'), ['controller' => 'panel', 'action' => 'index'])
            ->add($this->getTranslator()->trans('menuSettings'), ['controller' => 'panel', 'action' => 'settings'])
            ->add($this->getTranslator()->trans('menuEditProfile'), ['controller' => 'panel', 'action' => 'profile']);

        $profileFieldsContentMapper = new ProfileFieldsContentMapper();
        $profileFieldsMapper = new ProfileFieldsMapper();
        $profileFieldsTranslationMapper = new ProfileFieldsTranslationMapper();

        $profileFieldsContent = $profileFieldsContentMapper->getProfileFieldContentByUserId($this->getUser()->getId());
        $profileFields = $profileFieldsMapper->getProfileFields(['hidden' => 0]);
        $profileFieldsTranslation = $profileFieldsTranslationMapper->getProfileFieldTranslationByLocale($this->getTranslator()->getLocale());

        $this->getView()->set('profileFieldsContent', $profileFieldsContent)
            ->set('profileFields', $profileFields)
            ->set('profileFieldsTranslation', $profileFieldsTranslation);

        if ($this->getRequest()->isPost()) {
            Validation::setCustomFieldAliases([
                'email' => 'profileEmail',
                'homepage' => 'profileHomepage'
            ]);

            $post = [
                'email' => trim($this->getRequest()->getPost('email'), " \f\n\r\t\v\x00"),
                'firstname' => trim($this->getRequest()->getPost('first-name'), " \f\n\r\t\v\x00"),
                'lastname' => trim($this->getRequest()->getPost('last-name'), " \f\n\r\t\v\x00"),
                'gender' => trim($this->getRequest()->getPost('gender'), " \f\n\r\t\v\x00"),
                'city' => trim($this->getRequest()->getPost('city'), " \f\n\r\t\v\x00")
            ];

            foreach ($profileFields as $profileField) {
                if ($profileField->getType() != 1) {
                    $index = 'profileField' . $profileField->getId();
                    if ($this->getRequest()->getPost($index) === null) {
                        // This is for example the case if an external module added a profile field.
                        // Skip this profile field so the value doesn't get deleted.
                        continue;
                    }
                    if ($profileField->getType() == 4) {
                        $post[$index] = json_encode($this->getRequest()->getPost($index));
                    } else {
                        $post[$index] = trim($this->getRequest()->getPost($index), " \f\n\r\t\v\x00");
                        // Date fields submit Y-m-d (native date field); they are still stored as d.m.Y.
                        if ($profileField->getType() == 6 && validateDate($post[$index], 'Y-m-d')) {
                            $post[$index] = \DateTime::createFromFormat('Y-m-d', $post[$index])->format('d.m.Y');
                        }
                    }
                }
            }

            $validation = Validation::create($post, [
                'email' => 'required|email'
            ]);

            $birthday = '';
            if ($this->getRequest()->getPost('birthday') != '') {
                $birthday = new IlchDate($this->getRequest()->getPost('birthday'));
            }

            if ($validation->isValid()) {
                $model = new UserModel();
                $model->setId($this->getUser()->getId())
                    ->setEmail($post['email'])
                    ->setFirstName($post['firstname'])
                    ->setLastName($post['lastname'])
                    ->setGender($post['gender'])
                    ->setCity($post['city'])
                    ->setBirthday($birthday);
                $profilMapper->save($model);

                foreach ($profileFields as $profileField) {
                    if ($profileField->getType() != 1) {
                        $index = 'profileField' . $profileField->getId();
                        $profileFieldsContent = new ProfileFieldContentModel();
                        $profileFieldsContent->setFieldId($profileField->getId())
                            ->setUserId($this->getUser()->getId())
                            ->setValue($post[$index]);
                        $profileFieldsContentMapper->save($profileFieldsContent);
                    }
                }

                $this->redirect(['action' => 'profile']);
            } else {
                $this->addMessage($validation->getErrorBag()->getErrorMessages(), 'danger', true);
                $this->redirect()
                    ->withInput($post)
                    ->withErrors($validation->getErrorBag())
                    ->to(['action' => 'profile']);
            }
        }
    }

    public function avatarAction()
    {
        $profilMapper = new UserMapper();
        $settingMapper = new SettingMapper();

        $avatarAllowedFiletypes = $this->getConfig()->get('avatar_filetypes');
        $avatarHeight = $this->getConfig()->get('avatar_height');
        $avatarWidth = $this->getConfig()->get('avatar_width');
        $avatarSize = $this->getConfig()->get('avatar_size');

        $this->getLayout()->getHmenu()
            ->add($this->getTranslator()->trans('menuPanel'), ['controller' => 'panel', 'action' => 'index'])
            ->add($this->getTranslator()->trans('menuSettings'), ['controller' => 'panel', 'action' => 'settings'])
            ->add($this->getTranslator()->trans('menuAvatar'), ['controller' => 'panel', 'action' => 'avatar']);

        if ($this->getRequest()->isPost()) {
            if (!empty($_FILES['avatar']['name'])) {
                $path = $this->getConfig()->get('avatar_uploadpath');
                $file = $_FILES['avatar']['name'];
                $file_tmpe = $_FILES['avatar']['tmp_name'];
                $endung = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                $file_size = $_FILES['avatar']['size'];
                $imageInfo = getimagesize($file_tmpe);

                if (\in_array($endung, explode(' ', $avatarAllowedFiletypes)) && strncmp($imageInfo['mime'], 'image/', 6) === 0) {
                    $width = $imageInfo[0];
                    $height = $imageInfo[1];

                    if ($file_size <= $avatarSize) {
                        $avatar = $path . $this->getUser()->getId() . '.' . $endung;

                        if ($this->getUser()->getAvatar() != '') {
                            $settingMapper = new SettingMapper();
                            $settingMapper->delAvatarById($this->getUser()->getId());
                        }

                        if (move_uploaded_file($file_tmpe, $avatar)) {
                            if ($width > $avatarWidth || $height > $avatarHeight) {
                                $upload = new Upload();

                                if ($upload->enoughFreeMemory($avatar)) {
                                    $thumb = new Thumbnail();
                                    $thumb -> Thumbsize = ($avatarWidth <= $avatarHeight) ? $avatarWidth : $avatarHeight;
                                    $thumb -> Square = true;
                                    $thumb -> Thumblocation = $path;
                                    $thumb -> Cropimage = [3,1,50,50,50,50];
                                    $thumb -> Createthumb($avatar, 'file');
                                    $this->addMessage('successAvatar');
                                } else {
                                    unlink($avatar);
                                    $this->addMessage('failedFilesize', 'warning');
                                }
                            }
                        }

                        $model = new UserModel();
                        $model->setId($this->getUser()->getId())
                            ->setAvatar($avatar);
                        $profilMapper->save($model);
                    } else {
                        $this->addMessage('failedFilesize', 'warning');
                    }
                } else {
                    $this->addMessage('failedFiletypes', 'warning');
                }

                $this->redirect(['action' => 'avatar']);
            } elseif ($this->getRequest()->getPost('avatar_delete') != '') {
                $settingMapper = new SettingMapper();
                $settingMapper->delAvatarById($this->getUser()->getId());

                $this->addMessage('avatarSuccessDelete');
                $this->redirect(['action' => 'avatar']);
            }
        }

        $this->getView()->set('settingMapper', $settingMapper)
            ->set('avatar_height', $avatarHeight)
            ->set('avatar_width', $avatarWidth)
            ->set('avatar_size', $avatarSize)
            ->set('avatar_filetypes', $avatarAllowedFiletypes);
    }

    public function signatureAction()
    {
        $profilMapper = new UserMapper();
        $signatureMaxLength = (int)$this->getConfig()->get('signature_maxlength');

        $this->getLayout()->getHmenu()
            ->add($this->getTranslator()->trans('menuPanel'), ['controller' => 'panel', 'action' => 'index'])
            ->add($this->getTranslator()->trans('menuSettings'), ['controller' => 'panel', 'action' => 'settings'])
            ->add($this->getTranslator()->trans('menuSignature'), ['controller' => 'panel', 'action' => 'signature']);

        if ($this->getRequest()->isPost()) {
            $signature = trim($this->getRequest()->getPost('signature'), " \f\n\r\t\v\x00");

            if ($signatureMaxLength > 0 && mb_strlen($signature, 'UTF-8') > $signatureMaxLength) {
                $this->addMessage('signatureTooLong', 'danger');
                $this->redirect()
                    ->withInput(['signature' => $signature])
                    ->to(['action' => 'signature']);
            }

            $model = new UserModel();
            $model->setId($this->getUser()->getId())
                ->setSignature($signature);
            $profilMapper->save($model);

            $this->addMessage('saveSuccess');
            $this->redirect(['action' => 'signature']);
        }

        $this->getView()->set('signature_maxlength', $signatureMaxLength);
    }

    public function passwordAction()
    {
        $profilMapper = new UserMapper();

        $this->getLayout()->getHmenu()
            ->add($this->getTranslator()->trans('menuPanel'), ['controller' => 'panel', 'action' => 'index'])
            ->add($this->getTranslator()->trans('menuSettings'), ['controller' => 'panel', 'action' => 'settings'])
            ->add($this->getTranslator()->trans('menuPassword'), ['controller' => 'panel', 'action' => 'password']);

        if ($this->getRequest()->isPost()) {
            Validation::setCustomFieldAliases([
                'password' => 'profileNewPassword',
                'password2' => 'profileNewPasswordRetype',
            ]);

            $validation = Validation::create($this->getRequest()->getPost(), [
                'password' => 'required|min:6,string|max:30,string',
                'password2' => 'required|same:password,strict|min:6,string|max:30,string'
            ]);

            if ($validation->isValid()) {
                // Delete all stored authTokens of a user when he changes his password.
                // This will invalidate all possibly stolen rememberMe-cookies.
                $authTokenMapper = new AuthTokenMapper();
                $authTokenMapper->deleteAllAuthTokenOfUser($this->getUser()->getId());

                $model = new UserModel();
                $model->setId($this->getUser()->getId())
                    ->setPassword((new PasswordService())->hash($this->getRequest()->getPost('password')));
                $profilMapper->save($model);

                // Changed credentials, so the session gets a new id.
                regenerateSessionId();

                $this->redirect()
                    ->withMessage('passwordSuccess')
                    ->to(['action' => 'password']);
            } else {
                $this->addMessage($validation->getErrorBag()->getErrorMessages(), 'danger', true);
                $this->redirect()
                    ->withErrors($validation->getErrorBag())
                    ->to(['action' => 'password']);
            }
        }
    }

    public function settingAction()
    {
        $profilMapper = new UserMapper();

        $this->getLayout()->getHmenu()
            ->add($this->getTranslator()->trans('menuPanel'), ['controller' => 'panel', 'action' => 'index'])
            ->add($this->getTranslator()->trans('menuSettings'), ['controller' => 'panel', 'action' => 'settings'])
            ->add($this->getTranslator()->trans('menuSetting'), ['controller' => 'panel', 'action' => 'setting']);

        if ($this->getRequest()->isPost()) {
            $validation = Validation::create($this->getRequest()->getPost(), [
                'optMail' => 'required|numeric|integer|min:0|max:1',
                'optComments' => 'required|numeric|integer|min:0|max:1'
            ]);

            if ($validation->isValid()) {
                $model = new UserModel();
                $model->setId($this->getUser()->getId())
                    ->setLocale($this->getRequest()->getPost('locale'))
                    ->setOptMail($this->getRequest()->getPost('optMail'))
                    ->setOptComments($this->getRequest()->getPost('optComments'));
                $profilMapper->save($model);

                $this->redirect()
                    ->withMessage('saveSuccess')
                    ->to(['action' => 'setting']);
            } else {
                $this->addMessage($validation->getErrorBag()->getErrorMessages(), 'danger', true);
                $this->redirect()
                    ->withInput()
                    ->withErrors($validation->getErrorBag())
                    ->to(['action' => 'setting']);
            }
        }

        $this->getView()->set('languages', $this->getTranslator()->getLocaleList());
    }

    public function deleteaccountAction()
    {
        $commentMapper = new CommentMapper();
        $userMapper = new UserMapper();
        $authTokenMapper = new AuthTokenMapper();
        $statisticMapper = new StatisticMapper();

        $this->getLayout()->getHmenu()
            ->add($this->getTranslator()->trans('menuPanel'), ['controller' => 'panel', 'action' => 'index'])
            ->add($this->getTranslator()->trans('menuSettings'), ['controller' => 'panel', 'action' => 'settings'])
            ->add($this->getTranslator()->trans('menuDeleteAccount'), ['controller' => 'panel', 'action' => 'deleteaccount']);

        if ($this->getRequest()->isSecure()) {
            $userId = $this->getUser()->getId();
            if ($this->getUser()->hasGroup(1) && $userMapper->getAdministratorCount() === 1) {
                $this->addMessage('delLastAdminProhibited', 'warning');
                $this->redirect(['controller' => 'panel', 'action' => 'deleteaccount']);
            } elseif ($this->getConfig()->get('userdeletetime') == 0) {
                if ($this->getUser()->getAvatar() !== 'static/img/noavatar.jpg') {
                    unlink($this->getUser()->getAvatar());
                }

                if (is_dir(APPLICATION_PATH . '/modules/user/static/upload/gallery/' . $userId)) {
                    $path = APPLICATION_PATH . '/modules/user/static/upload/gallery/' . $userId;
                    $files = array_diff(scandir($path), ['.', '..']);

                    foreach ($files as $file) {
                        unlink(realpath($path) . '/' . $file);
                    }

                    rmdir($path);
                }

                if ($userMapper->delete($userId)) {
                    // AuthTokens, auth providers, profile field content, friends and dialogs connected to the user get deleted due to FKCs.
                    $statisticMapper->deleteUserOnline($userId);
                    $commentMapper->deleteByKey('user/profil/index/user/' . $userId . '/');
                }

                if (!empty($_COOKIE['remember'])) {
                    list($selector) = explode(':', $_COOKIE['remember']);
                    $authTokenMapper->deleteAuthToken($selector);

                    setcookieIlch('remember', '', strtotime('-1 hours'));
                }

                $_SESSION = [];
                \Ilch\Registry::remove('user');

                if (ini_get('session.use_cookies')) {
                    setcookieIlch(session_name(), '', strtotime('-12 hours'));
                }

                session_destroy();

                $this->redirect([]);
            } else {
                $userMapper->selectsdelete($userId, new IlchDate());
                $this->redirect(['module' => 'admin/admin', 'controller' => 'login', 'action' => 'logout', 'from_frontend' => 1]);
            }
        }

        $this->getView()->set('delete_time', $this->getConfig()->get('userdeletetime'));
    }

    public function dialogAction()
    {
        $dialogMapper = new DialogMapper();
        $ilchdate = new IlchDate();

        $this->getLayout()->getHmenu()
            ->add($this->getTranslator()->trans('menuPanel'), ['controller' => 'panel', 'action' => 'index'])
            ->add($this->getTranslator()->trans('menuDialog'), ['controller' => 'panel', 'action' => 'dialog']);

        $c_id = $this->getRequest()->getParam('id');

        if ($c_id) {
            if (!is_numeric($c_id)) {
                $this->redirect()
                    ->withMessage('dialogNotExisting', 'danger')
                    ->to(['action' => 'dialog']);
            }

            $user = $dialogMapper->getDialogCheckByCId($c_id);

            if (!$user) {
                $this->redirect()
                    ->withMessage('dialogNotExisting', 'danger')
                    ->to(['action' => 'dialog']);
            }

            if ($this->getUser()->getId() != $user->getUserTwo()) {
                $user_one = $user->getUserTwo();
                $user_two = $user->getUserOne();
            } else {
                $user_one = $user->getUserOne();
                $user_two = $user->getUserTwo();
            }

            if ($this->getUser()->getId() == $user_two) {
                if ($this->getRequest()->isPost()) {
                    $u_id_fk = $this->getUser()->getId();
                    $text = trim($this->getRequest()->getPost('text'), " \f\n\r\t\v\x00");

                    $model = new DialogModel();
                    $model->setCId($c_id)
                        ->setId($u_id_fk)
                        ->setTime($ilchdate->toDb())
                        ->setText($text);
                    $dialogMapper->save($model);

                    $dialogMapper->unhideDialog($c_id, $user_one);

                    $this->redirect(['action' => 'dialog','id' => $c_id]);
                } else {
                    $dialogMapper->markAllAsRead($c_id, $this->getUser()->getId());
                    // Render the initial window of messages server-side so the chat is not empty on first paint.
                    $this->getView()->set('inbox', $dialogMapper->getDialogMessage($c_id, self::DIALOG_INITIAL_WINDOW));
                }
            } else {
                $this->redirect(['action' => 'dialog']);
            }

            $dialogMapper->unhideDialog($c_id, $this->getUser()->getId());
            $this->getView()->set('dialog', $dialogMapper->getDialogByCId($user_one));
        }

        $this->getView()->set('dialogs', $dialogMapper->getDialog($this->getUser()->getId(), ($this->getRequest()->getParam('showhidden') == 1)));
        $this->getView()->set('dialogsHidden', $dialogMapper->hasHiddenDialog($this->getUser()->getId()));
    }

    public function hidedialogAction()
    {
        if ($this->getRequest()->isSecure()) {
            $c_id = $this->getRequest()->getParam('id');

            $dialogMapper = new DialogMapper();
            $dialog = $dialogMapper->getDialogCheckByCId($c_id);

            // Allow hiding of dialog if user is part of the conversation.
            if (($dialog->getUserOne() == $this->getUser()->getId()) || ($dialog->getUserTwo() == $this->getUser()->getId())) {
                $dialogMapper->hideDialog($c_id, $this->getUser()->getId());

                $this->redirect()
                    ->withMessage('hideDialogSuccess')
                    ->to(['action' => 'dialog']);
            }
        }

        $this->redirect(['action' => 'dialog']);
    }

    public function unhideDialogAction()
    {
        if ($this->getRequest()->isSecure()) {
            $c_id = $this->getRequest()->getParam('id');

            $dialogMapper = new DialogMapper();

            $dialogMapper->unhideDialog($c_id, $this->getUser()->getId());

            $this->redirect()
                ->withMessage('unhideDialogSuccess')
                ->to(['action' => 'dialog', 'showhidden' => 1]);
        }

        $this->redirect(['action' => 'dialog', 'showhidden' => 1]);
    }

    public function dialogmessageAction()
    {
        if ($this->getRequest()->isPost('fetch')) {
            $dialogMapper = new DialogMapper();
            $c_id = (int) $this->getRequest()->getParam('id');
            $userId = $this->getUser()->getId();

            // Only participants of the conversation may fetch its messages.
            $dialog = $dialogMapper->getDialogCheckByCId($c_id);
            if ($dialog === null || ($dialog->getUserOne() != $userId && $dialog->getUserTwo() != $userId)) {
                return;
            }

            $dialogMapper->markAllAsRead($c_id, $userId);

            $before = $this->getRequest()->getPost('before');
            $lastCrId = $this->getRequest()->getPost('lastCrId');

            if (is_numeric($before)) {
                // Scroll-up pagination: load the next batch of older messages.
                $this->getView()->set('inbox', $dialogMapper->getDialogMessageBefore($c_id, (int) $before, self::DIALOG_BATCH_SIZE));
            } elseif (is_numeric($lastCrId)) {
                // Polling: load only the messages newer than the last one the client has.
                $this->getView()->set('inbox', $dialogMapper->getDialogMessageAfter($c_id, (int) $lastCrId));
            } else {
                // Fallback (e.g. a conversation without any loaded message yet).
                $this->getView()->set('inbox', $dialogMapper->getDialogMessage($c_id));
            }
        }
    }

    public function deletedialogmessageAction()
    {
        $id = $this->getRequest()->getParam('id');
        $dialogMapper = new DialogMapper();

        // Check if the current user is the author of the message.
        if ($this->getRequest()->isSecure() && $dialogMapper->isMessageOfUser($id, $this->getUser()->getId())) {
            $dialogMapper->deleteMessageOfUser($id, $this->getUser()->getId());
        }
    }

    public function deletedialogAction()
    {
        $dialogMapper = new DialogMapper();
        $id = $this->getRequest()->getParam('id');
        // Get current user to delete messages of that user within a dialog.
        $userId = $this->getUser()->getId();

        if ($id && $userId && $this->getRequest()->isSecure()) {
            $dialogMapper->permanentlyHideOrDeleteDialog($id, $userId);
        }

        $this->redirect(['action' => 'dialog']);
    }

    public function dialognewAction()
    {
        $DialogMapper = new DialogMapper();
        $ilchdate = new IlchDate();
        $userMapper = new UserMapper();

        $user_one = $this->getUser()->getId();
        $user_two = $this->getRequest()->getParam('id');

        if ($user_two && is_numeric($user_two) && ($user_one != $user_two)) {
            $c_exist = $DialogMapper->getDialogCheck($user_one, $user_two);

            if (!$c_exist) {
                if ($userMapper->userWithIdExists($user_two)) {
                    $model = new DialogModel();
                    $model->setUserOne($user_one)
                        ->setUserTwo($user_two)
                        ->setTime($ilchdate->toDb());
                    $DialogMapper->save($model);

                    $c_id = $DialogMapper->getDialogId($user_one);
                    $this->redirect(['action' => 'dialog', 'id' => $c_id->getCId()]);
                }
            } else {
                $this->redirect(['action' => 'dialog', 'id' => $c_exist->getCId()]);
            }
        }

        $this->redirect()
            ->withMessage('userNotFound', 'danger')
            ->to(['action' => 'dialog']);
    }

    public function friendsAction()
    {
        $friendsMapper = new FriendsMapper();

        $this->getView()->set('friends', $friendsMapper->getFriendsByUserId($this->getUser()->getId()));
    }

    public function sendFriendRequestAction()
    {
        $userId = $this->getUser()->getId();
        $id = filter_var($this->getRequest()->getParam('id'), FILTER_VALIDATE_INT);

        if (
            $this->getRequest()->isSecure()
            && $id !== false
            && $id !== $userId
            && (new UserMapper())->userWithIdExists($id)
        ) {
            $friendsMapper = new FriendsMapper();
            $friendsMapper->addFriend($userId, $id);
            $this->addMessage('sendFriendRequestSuccess');
            $this->redirect(['controller' => 'profil', 'action' => 'index', 'user' => $id]);
        }

        $this->addMessage('sendFriendRequestFail', 'warning');
        $this->redirect(['controller' => 'panel', 'action' => 'index']);
    }

    public function approveFriendRequestAction()
    {
        $userId = $this->getUser()->getId();
        $id = filter_var($this->getRequest()->getParam('id'), FILTER_VALIDATE_INT);

        if ($this->getRequest()->isSecure() && $id !== false) {
            $friendsMapper = new FriendsMapper();

            // Only approve if the given user actually sent an open request to the
            // current user. Without this check, addFriend() below would create an
            // approved relation out of thin air.
            if ($friendsMapper->hasOpenFriendRequest($id, $userId)) {
                // Flips the request row (user_id = $id, friend_user_id = $userId) to approved.
                // Creates the reciprocal relation (user_id = $userId, friend_user_id = $id).
                $friendsMapper->approveFriendRequest($userId, $id);
                // Creates the reciprocal relation (user_id = $userId, friend_user_id = $id).
                $friendsMapper->addFriend($userId, $id, 1);
                $this->addMessage('approveFriendRequestSuccess');
            } else {
                $this->addMessage('approveFriendRequestFail', 'warning');
            }
        } else {
            $this->addMessage('approveFriendRequestFail', 'warning');
        }

        $this->redirect(['controller' => 'panel', 'action' => 'index']);
    }

    public function removeFriendAction()
    {
        $userId = $this->getUser()->getId();
        $id = filter_var($this->getRequest()->getParam('id'), FILTER_VALIDATE_INT);

        if ($this->getRequest()->isSecure() && $id !== false && $id !== $userId) {
            $friendsMapper = new FriendsMapper();

            // Remove the relation in the current user's direction only ($userId -> $id).
            // The reciprocal row ($id -> $userId) is kept on purpose: unfriending is
            // one-sided, and that row is removed automatically when the user account
            // is deleted (foreign keys with ON DELETE CASCADE).
            $friendsMapper->deleteFriendOfUser($userId, $id);
            $this->addMessage('removeFriendSuccess');
            $this->redirect(['controller' => 'panel', 'action' => 'index']);
        } else {
            $this->addMessage('removeFriendFail', 'warning');
            $this->redirect(['controller' => 'panel', 'action' => 'index']);
        }
    }

    public function galleryAction()
    {
        $galleryMapper = new GalleryMapper();
        $imageMapper = new GalleryImageMapper();

        $this->getLayout()->getHmenu()
            ->add($this->getTranslator()->trans('menuPanel'), ['controller' => 'panel', 'action' => 'index'])
            ->add($this->getTranslator()->trans('menuGallery'), ['controller' => 'panel', 'action' => 'gallery']);

        /*
         * Save the item tree to the database.
         */
        if ($this->getRequest()->getPost('saveGallery')) {
            $userId = $this->getUser()->getId();

            $sortItems = json_decode((string)$this->getRequest()->getPost('hiddenMenu'));
            if (!is_array($sortItems)) {
                $sortItems = [];
            }
            $items = $this->getRequest()->getPost('items');
            if (!is_array($items)) {
                $items = [];
            }
            $oldItems = $galleryMapper->getGalleryItems($userId);

            $ownItemIds = [];
            if (!empty($oldItems)) {
                foreach ($oldItems as $oldItem) {
                    $ownItemIds[(int)$oldItem->getId()] = true;
                }
            }

            /*
             * Delete old entries from the database.
             */
            if (!empty($oldItems)) {
                foreach ($oldItems as $oldItem) {
                    if (!isset($items[(int)$oldItem->getId()])) {
                        $galleryMapper->deleteItem($oldItem);
                    }
                }
            }

            if ($items) {
                /*
                 * Keys are client-side DOM ids: "list_5" for existing items,
                 * "tmp999" for new ones. Strip the "list_" prefix and keep the
                 * values as strings: an int cast would flatten the tree before
                 * the tmp remap below can run.
                 */
                $sortArray = [];

                foreach ($sortItems as $sortItem) {
                    if (is_object($sortItem) && isset($sortItem->id)) {
                        $key = str_replace('list_', '', (string)$sortItem->id);
                        $parentId = isset($sortItem->parent_id)
                            ? str_replace('list_', '', (string)$sortItem->parent_id)
                            : '0';
                        $sortArray[$key] = $parentId;
                    }
                }

                foreach ($items as $item) {
                    if (!is_array($item) || !isset($item['id'], $item['title'], $item['type']) || !is_string($item['id'])) {
                        continue;
                    }

                    $type = (int)$item['type'];
                    if (!in_array($type, [0, 1], true)) {
                        continue;
                    }

                    // "0" => private, anything else => public
                    $visibility = ((string)($item['visibility'] ?? '1') === '0') ? 0 : 1;

                    $galleryItem = new GalleryItemModel();
                    $tmpKey = null;

                    if (preg_match('/^tmp_?\d+$/', $item['id'])) {
                        $tmpKey = $item['id'];   // new (unsaved) item
                    } else {
                        $itemId = (int)$item['id'];
                        if (!isset($ownItemIds[$itemId])) {   // only own items
                            continue;
                        }
                        $galleryItem->setId($itemId);
                    }

                    $galleryItem
                        ->setUserId($userId)
                        ->setType($type)
                        ->setTitle($item['title'])
                        ->setDesc($item['desc'] ?? '')
                        ->setIsPublic($visibility);
                    $newId = $galleryMapper->saveItem($galleryItem);

                    if ($tmpKey !== null) {
                        $ownItemIds[$newId] = true;   // own item for the sort loop
                        foreach ($sortArray as $id => $parentId) {
                            if ($id === $tmpKey) {
                                unset($sortArray[$id]);
                                $sortArray[$newId] = $parentId;
                            }
                            if ($parentId === $tmpKey) {        // children of this new node
                                $sortArray[$id] = (string)$newId;
                            }
                        }
                    }
                }

                $sort = 0;

                foreach ($sortArray as $id => $parent) {
                    // Skip un-remapped tmp keys: the node or its parent is unknown.
                    if (!is_numeric($id) || !is_numeric($parent)) {
                        continue;
                    }

                    $id = (int)$id;
                    $parent = (int)$parent;

                    if (
                        !isset($ownItemIds[$id])
                        || ($parent !== 0 && !isset($ownItemIds[$parent]))
                    ) {   // only own node and parent
                        continue;
                    }

                    $galleryItem = new GalleryItemModel();
                    $galleryItem->setId($id)
                        ->setSort($sort)
                        ->setParentId($parent);
                    $galleryMapper->saveItem($galleryItem);
                    $sort += 10;
                }
            }

            $this->addMessage('saveSuccess');
            $this->redirect(['action' => 'gallery']);
        }

        $this->getView()->set('galleryItems', $galleryMapper->getGalleryItemsByParent($this->getUser()->getId(), 0))
            ->set('galleryMapper', $galleryMapper)
            ->set('imageMapper', $imageMapper)
            ->set('galleryAllowed', $this->getConfig()->get('usergallery_allowed'))
            ->set('profil', $this->getUser());
    }

    public function treatGalleryAction()
    {
        $imageMapper = new GalleryImageMapper();
        $pagination = new \Ilch\Pagination();
        $galleryMapper = new GalleryMapper();

        $userId = $this->getUser()->getId();
        $id = (int)$this->getRequest()->getParam('id');
        $gallery = $galleryMapper->getGalleryById($id);

        if ($gallery === null || (int)$gallery->getUserId() !== $userId) {
            $this->redirect()
                ->withMessage('badRequest', 'warning')
                ->to(['action' => 'gallery']);
        }

        $this->getLayout()->getHmenu()
            ->add($this->getTranslator()->trans('menuPanel'), ['controller' => 'panel', 'action' => 'index'])
            ->add($this->getTranslator()->trans('menuGallery'), ['controller' => 'panel', 'action' => 'gallery'])
            ->add($gallery->getTitle(), ['controller' => 'panel', 'action' => 'treatgallery', 'id' => $id]);

        if ($this->getRequest()->getPost('action') === 'delete') {
            $mediaMapper = new MediaMapper();

            $validMediaIds = [];
            foreach ($imageMapper->getImageByGalleryId($id) ?? [] as $img) {
                $validMediaIds[(string)$img->getImageId()] = true;
            }

            $checkedImages = $this->getRequest()->getPost('check_gallery');
            if (!is_array($checkedImages)) {
                $checkedImages = [];
            }

            foreach ($checkedImages as $imageId) {
                if (!isset($validMediaIds[(string)$imageId])) {
                    continue;
                }

                $imageMapper->deleteByImageId((int)$imageId, $userId);   // remove gallery rows first
                $mediaMapper->delMediaById((int)$imageId);
            }

            $this->addMessage('deleteSuccess');
            $this->redirect(['action' => 'treatgallery', 'id' => $id]);
        }

        if ($this->getRequest()->getPost()) {
            $mediaMapper = new MediaMapper();
            $moveImages = $this->getRequest()->getPost('check_image');
            if (!is_array($moveImages)) {
                $moveImages = [];
            }

            foreach ($moveImages as $imageId) {
                if ($mediaMapper->getMediaById((int)$imageId, $userId) === null) {   // only move own media
                    continue;
                }

                $model = new GalleryImageModel();
                $model->setUserId($userId);
                $model->setImageId($imageId);
                $model->setCat($id);
                $imageMapper->save($model);
            }
        }

        $pagination->setRowsPerPage(!$this->getConfig()->get('user_picturesPerPage') ? $this->getConfig()->get('defaultPaginationObjects') : $this->getConfig()->get('user_picturesPerPage'));
        $pagination->setPage($this->getRequest()->getParam('page'));
        $this->getView()->set('image', $imageMapper->getImageByGalleryId($id, $pagination))
            ->set('pagination', $pagination)
            ->set('galleryTitle', $gallery->getTitle());
    }

    public function treatGalleryImageAction()
    {
        $imageMapper = new GalleryImageMapper();
        $galleryMapper = new GalleryMapper();

        $userId = $this->getUser()->getId();
        $id = (int)$this->getRequest()->getParam('id');
        $galleryId = (int)$this->getRequest()->getParam('gallery');

        $image = $imageMapper->getImageById($id);
        $gallery = $galleryMapper->getGalleryById($galleryId);

        if (
            $image === null
            || $gallery === null
            || (int)$image->getUserId() !== $userId
            || (int)$image->getCat() !== $galleryId
        ) {
            $this->redirect()
                ->withMessage('badRequest', 'warning')
                ->to(['action' => 'gallery']);
        }

        $this->getLayout()->getHmenu()
            ->add($this->getTranslator()->trans('menuPanel'), ['controller' => 'panel', 'action' => 'index'])
            ->add($this->getTranslator()->trans('menuGallery'), ['controller' => 'panel', 'action' => 'gallery'])
            ->add($gallery->getTitle(), ['controller' => 'panel', 'action' => 'treatgallery', 'id' => $galleryId])
            ->add($this->getTranslator()->trans('treatImage'), ['action' => 'treatgalleryimage', 'gallery' => $galleryId, 'id' => $id]);

        if ($this->getRequest()->getPost()) {
            $visibility = ((string)$this->getRequest()->getPost('imageVisibility') === '0') ? 0 : 1;

            $model = new GalleryImageModel();
            $model->setId($id)
                ->setImageTitle((string)$this->getRequest()->getPost('imageTitle'))
                ->setImageDesc((string)$this->getRequest()->getPost('imageDesc'))
                ->setIsPublic($visibility);
            $imageMapper->saveImageTreat($model);

            $this->addMessage('saveSuccess');

            $image = $imageMapper->getImageById($id);   // refresh so the form shows the saved values
        }

        $this->getView()->set('image', $image);
    }

    public function delGalleryImageAction()
    {
        $imageMapper = new GalleryImageMapper();
        $mediaMapper = new MediaMapper();

        if ($this->getRequest()->isSecure()) {
            $userId = $this->getUser()->getId();
            $mediaId = (int)$this->getRequest()->getParam('id');

            $image = $imageMapper->getImageByMediaId($mediaId, $userId);

            if ($image !== null) {
                $imageMapper->deleteByImageId($mediaId, $userId);
                $mediaMapper->delMediaById($mediaId);

                $this->addMessage('deleteSuccess');
            } else {
                $this->addMessage('badRequest', 'warning');
            }

            $this->redirect(['action' => 'treatgallery', 'id' => $this->getRequest()->getParam('gallery')]);
        }
    }

    public function providersAction()
    {
        $authProvider = new AuthProvider();

        $this->getView()->set('authProvider', $authProvider)
            ->set('providers', $authProvider->getProviders());
    }

    public function notificationsAction()
    {
        $this->getLayout()->getHmenu()
            ->add($this->getTranslator()->trans('menuPanel'), ['controller' => 'panel', 'action' => 'index'])
            ->add($this->getTranslator()->trans('menuSettings'), ['controller' => 'panel', 'action' => 'settings'])
            ->add($this->getTranslator()->trans('menuNotifications'), ['controller' => 'panel', 'action' => 'notifications']);

        $notificationPermissionMapper = new NotificationPermissionMapper();

        if ($this->getRequest()->getPost('action') === 'delete' && $this->getRequest()->getPost('check_notificationPermissions')) {
            $idsNotificationPermissions = $this->getRequest()->getPost('check_notificationPermissions');
            $notificationPermissionMapper->deletePermissionsById($idsNotificationPermissions, $this->getUser()->getId());
        }

        $this->getView()->set('notificationPermissions', $notificationPermissionMapper->getPermissionsByUserId($this->getUser()->getId()));
    }

    public function deletePermissionAction()
    {
        if ($this->getRequest()->isSecure()) {
            $notificationPermissionMapper = new NotificationPermissionMapper();

            $notificationPermissionMapper->deletePermissionsById([$this->getRequest()->getParam('id')], $this->getUser()->getId());
            $this->addMessage('deleteSuccess');
        }

        $this->redirect(['action' => 'notifications']);
    }

    public function changePermissionAction()
    {
        if ($this->getRequest()->isSecure()) {
            $notificationPermissionMapper = new NotificationPermissionMapper();

            $value = !($this->getRequest()->getParam('revoke') === 'true');
            $notificationPermissionMapper->updatePermissionGrantedById([$this->getRequest()->getParam('id')], $this->getUser()->getId(), $value);

            if ($this->getRequest()->getParam('all')) {
                $notificationPermissionMapper->deleteOtherPermissionsOfModule($this->getRequest()->getParam('id'));
            }

            if ($value) {
                $this->addMessage('grantedPermissionSuccess');
            } else {
                $this->addMessage('revokePermissionSuccess');
            }
        }

        $this->redirect(['action' => 'notifications']);
    }

    public function deleteAction()
    {
        if ($this->getRequest()->isSecure()) {
            $id = $this->getRequest()->getParam('id');
            $userId = $this->getUser()->getId();

            if ($id && $userId) {
                $notificationsMapper = new NotificationsMapper();

                $notificationsMapper->deleteNotificationById($id, $userId);
            }
        }

        $this->redirect(['action' => 'index']);
    }

    public function revokePermissionAction()
    {
        if ($this->getRequest()->isSecure()) {
            $moduleKey = $this->getRequest()->getParam('key');
            $type = $this->getRequest()->getParam('type');
            $userId = $this->getUser()->getId();

            if ($moduleKey !== null) {
                $notificationPermissionMapper = new NotificationPermissionMapper();
                $notificationsMapper = new NotificationsMapper();

                if ($type !== null) {
                    // Don't show notifications of this specific type again.
                    $notificationPermissionMapper->updatePermissionGrantedOfModuleType($moduleKey, $type, $userId, false);
                    $notificationsMapper->deleteNotificationsByType($moduleKey, $type, $userId);
                    $this->addMessage('revokePermissionSuccessType');
                } else {
                    // Don't show any notifications of this module anymore.
                    // Delete all other more specific permissions.
                    $notificationPermissionMapper->deletePermissionOfModule($moduleKey, $userId);

                    $notificationPermission = new NotificationPermissionModel();
                    $notificationPermission->setUserId($userId);
                    $notificationPermission->setModule($moduleKey);
                    $notificationPermission->setType('');
                    $notificationPermission->setGranted(false);
                    $notificationPermissionMapper->addPermissionForModule($notificationPermission);

                    $notificationsMapper->deleteNotificationsByModule($moduleKey, $userId);
                    $this->addMessage('revokePermissionSuccess');
                }
            }
        }

        $this->redirect(['action' => 'index']);
    }
}
