<?php $profil = $this->get('profil'); ?>

<link href="<?=$this->getModuleUrl('static/css/user.css') ?>" rel="stylesheet">

<div class="row">
    <div class="col-xl-12 profile">
        <?php include APPLICATION_PATH . '/modules/user/views/panel/navi.php'; ?>

        <div class="profile-content active">
            <h1><?=$this->getTrans('settingsSignature') ?></h1>
            <form method="POST">
                <?=$this->getTokenField() ?>
                <div class="row mb-3">
                    <div class="col-xl-12">
                        <textarea class="form-control ckeditor"
                                  id="ck_1"
                                  name="signature"
                                  toolbar="ilch_html_frontend"><?=($this->originalInput('signature') != '') ? $this->escape($this->originalInput('signature')) : $this->escape($profil->getSignature()) ?></textarea>
                        <div class="text-end mt-2">
                            <span id="signature-counter" class="badge rounded-pill bg-secondary"></span>
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-xl-8">
                        <input type="submit"
                               class="btn btn-outline-secondary"
                               name="saveEntry"
                               value="<?=$this->getTrans('profileSubmit') ?>" />
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    // Live character counter for the signature editor. Counts the HTML source
    // length, which is the same basis the server-side limit uses.
    const signatureMaxLength = <?=$this->escape($this->get('signature_maxlength')) ?>;
    const signatureCounter = document.getElementById('signature-counter');

    const updateSignatureCounter = () => {
        const length = window.editor.getData().length;
        const overLimit = signatureMaxLength > 0 && length > signatureMaxLength;

        signatureCounter.textContent = signatureMaxLength > 0
            ? length + ' / ' + signatureMaxLength
            : String(length);
        signatureCounter.classList.toggle('bg-danger', overLimit);
        signatureCounter.classList.toggle('bg-secondary', !overLimit);
    };

    const waitForSignatureEditor = (triesLeft) => {
        if (window.editor) {
            // The change:data event is fired on the model's document, not on the model itself.
            window.editor.model.document.on('change:data', updateSignatureCounter);
            updateSignatureCounter();
        } else if (triesLeft > 0) {
            setTimeout(() => waitForSignatureEditor(triesLeft - 1), 100);
        }
    };
    waitForSignatureEditor(300);
</script>
<?=$this->getDialog('mediaModal', $this->getTrans('media'), '<iframe style="border:0;"></iframe>') ?>
