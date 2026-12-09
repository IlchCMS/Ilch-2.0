<?php

/**
 * @copyright Ilch 2
 */

return [
    // validation
    'errorsOccured' => 'The following errors occurred',
    'validation.errors.required.fieldIsRequired' => '%s must be filled out.',
    'validation.errors.required.fieldIsNotRequired' => '%s must not be filled out.',
    'validation.errors.same.fieldsDontMatch' => '%s must be equal to %s.',
    'validation.errors.same.fieldsMatch' => '%s cannot be equal to %s.',
    'validation.errors.captcha.wrongCaptcha' => '%s does not match the displayed character combination.',
    'validation.errors.grecaptcha.wrongCaptcha' => '%s failed.',
    'validation.errors.date.mustBeDate' => '%s is not a valid date or uses a wrong format (%s).',
    'validation.errors.url.noValidUrl' => '%s must be a valid URL.',
    'validation.errors.domain.noValidDomain' => '%s must be a valid domain.',
    'validation.errors.email.noValidEmail' => '%s must be a valid email address.',
    'validation.errors.unique.valueExists' => '%s `%s` is already in use.',
    'validation.errors.unique.valueNotExists' => '%s `%s` does not exist.',
    'validation.errors.numeric.mustBeNumeric' => '%s must be a valid numeric value.',
    'validation.errors.numeric.dontBeNumeric' => '%s cannot be a numeric value.',
    'validation.errors.integer.mustBeInteger' => '%s must be an integer.',
    'validation.errors.integer.dontBeInteger' => '%s cannot be an integer.',
    'validation.errors.size.numeric' => '%s must be exactly %s.',
    'validation.errors.size.string' => '%s must be %s characters.',
    'validation.errors.size.array' => '%s must contain %s items.',
    'validation.errors.min.numeric' => '%s must be at least %s.',
    'validation.errors.min.string' => '%s must be at least %s characters.',
    'validation.errors.min.array' => '%s must have at least %s items.',
    'validation.errors.max.numeric' => '%s may not be greater than %s.',
    'validation.errors.max.string' => '%s may not be greater than %s characters.',
    'validation.errors.max.array' => '%s may not have more than %s items.',
    'validation.errors.timezone.notAValidTimezone' => '%s is not a valid timezone.',
    'validation.errors.exists.resourceNotFound' => '%s was not found.',
    'validation.errors.exists.resourceFound' => '%s was found.',
    'validation.errors.date.tooEarly' => '%s must not be earlier than %s.',
    'validation.errors.date.tooLate' => '%s must not be later than %s.',
    'validation.errors.ip.noValidIp' => '%s must be a valid IP address.',
    'validation.errors.in.notInList' => '%s must be one of the following values: %s.',
    'validation.errors.boolean.notBoolean' => '%s must be a valid boolean value.',
    'validation.errors.uuid.noValidUuid' => '%s must be a valid UUID.',

    // general
    'saveSuccess' => 'Saved successfully',
    'deleteSuccess' => 'Deleted successfully',
    'updateSuccess' => 'Updated successfully',
    'close' => 'Close',
    'captcha' => 'Captcha',
    'submit' => 'Save',
    'reply' => 'Reply',
    'delete' => 'Delete',
    'edit' => 'Edit',
    'add' => 'Add',
    'deleteSelectedEntries' => 'Delete the selected entries?',
    'grecaptcha_info' => 'This site is protected by reCAPTCHA and the Google <a href="%s">Privacy Policy</a> and <a href="%s">Terms of Service</a> apply.',

    // e-mail
    'mailFrom' => 'From',
    'mailWriteBackLink' => 'Please use the following link to reply',
    'noReplyMailFooter' => 'Please do not reply to this email. This mailbox is not monitored, so you will not receive a response.',

    // seo
    'seo' => 'SEO',
    'seoDescription' => 'Description',
    'seoKeywords' => 'Keywords',

    // cookieconsent
    'dismissBTNText' => 'Got it!',
    'allowBTNText' => 'Allow cookies',
    'denyBTNText' => 'Decline',
    'policyLinkText' => 'Learn more',
    'policyInfoText' => 'This website uses cookies to ensure you get the best experience on our website.',

    // comment module
    'comments' => 'Comments',
    'commentUser' => 'User',
    'commentDateTime' => 'Date/Time',
    'iLike' => 'I like this',
    'notLike' => 'I dislike this',
    'loginRequired' => 'You need to be logged in to write a comment.',

    // month name
    'January' => 'January',
    'February' => 'February',
    'March' => 'March',
    'April' => 'April',
    'May' => 'May',
    'June' => 'June',
    'July' => 'July',
    'August' => 'August',
    'September' => 'September',
    'October' => 'October',
    'November' => 'November',
    'December' => 'December',

    // month name abbreviation (according to DIN ISO 8601)
    'Jan' => 'Jan.',
    'Feb' => 'Feb.',
    'Mar' => 'Mar.',
    'Apr' => 'Apr.',
    //'May' => 'May',
    'Jun' => 'Jun.',
    'Jul' => 'Jul.',
    'Aug' => 'Aug.',
    'Sep' => 'Sep.',
    'Oct' => 'Oct.',
    'Nov' => 'Nov.',
    'Dec' => 'Dec.',

    // weekday name
    'Monday' => 'Monday',
    'Tuesday' => 'Tuesday',
    'Wednesday' => 'Wednesday',
    'Thursday' => 'Thursday',
    'Friday' => 'Friday',
    'Saturday' => 'Saturday',
    'Sunday' => 'Sunday',

    // Globally needed translations for media (often used for the media modal).
    'media' => 'Media',
    'noMedias' => 'No media',

    // Globally needed translations for Choices.
    'choicesLoadingText' => 'Loading...',
    'choicesNoResultsText' => 'No results found',
    'choicesNoChoicesText' => 'No choices to choose from',
    'choicesItemSelectText' => 'Press to select',
    'choicesUniqueItemText' => 'Only unique values can be added',
    'choicesCustomAddItemText' => 'Only values matching specific conditions can be added',
    'choicesAddItemText' => 'Press Enter to add <b>"${value}"</b>',
    'choicesRemoveItemIconText' => 'Remove item',
    'choicesRemoveItemLabelText' => 'Remove item: ${value}',
    'choicesMaxItemText' => 'Only ${maxItemCount} values can be added',
];
