<h1>
    <?=$this->getTrans('certificate') ?>
    <a class="badge rounded-pill bg-secondary" data-bs-toggle="modal" data-bs-target="#infoModal">
        <i class="fa-solid fa-info"></i>
    </a>
</h1>
<?php if ($this->get('certificateMissing') == false): ?>
    <div class="table-responsive">
        <table class="table table-hover table-striped">
            <colgroup>
                <col class="col-xl-2">
                <col>
            </colgroup>
            <thead>
                <tr>
                    <th><?=$this->getTrans('property') ?></th>
                    <th><?=$this->getTrans('value') ?></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?=$this->getTrans('certificateValidFrom') ?></td>
                    <td>
                        <?php if ($this->get('certificate')['validFrom_time_t'] <= time()): ?>
                            <span class="text-success"><?=gmdate($this->getTrans('certificateDateFormat'), $this->get('certificate')['validFrom_time_t']) ?></span>
                        <?php else: ?>
                            <span class="text-danger"><?=gmdate($this->getTrans('certificateDateFormat'), $this->get('certificate')['validFrom_time_t']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td><?=$this->getTrans('certificateValidTo') ?></td>
                    <td>
                        <?php if ($this->get('certificate')['validTo_time_t'] >= time()): ?>
                            <span class="text-success"><?=gmdate($this->getTrans('certificateDateFormat'), $this->get('certificate')['validTo_time_t']) ?></span>
                        <?php else: ?>
                            <span class="text-danger"><?=gmdate($this->getTrans('certificateDateFormat'), $this->get('certificate')['validTo_time_t']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td><?=$this->getTrans('certificateKeyType') ?></td>
                    <td>
                        <?php if ($this->get('certificateKeyType') === 'RSA'): ?>
                            <span class="text-success"><?=$this->get('certificateKeyType') ?></span>
                        <?php else: ?>
                            <span class="text-danger"><?=$this->get('certificateKeyType') ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td><?=$this->getTrans('certificateKeySize') ?></td>
                    <td>
                        <?php if ($this->get('certificateKeyType') === 'RSA' && $this->get('certificateKeySize') >= 3072): ?>
                            <span class="text-success"><?=$this->get('certificateKeySize') . $this->getTrans('bit') ?></span>
                        <?php else: ?>
                            <span class="text-danger"><?=$this->get('certificateKeySize') . $this->getTrans('bit') ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td><?=$this->getTrans('certificateDigest') . ' (SHA-1)' ?></td>
                    <td><?=$this->get('certificateDigest') ?></td>
                </tr>
                <tr>
                    <td><?=$this->getTrans('certificateDigest') . ' (SHA-256)' ?></td>
                    <td><?=$this->get('certificateDigestSHA256') ?></td>
                </tr>
                <tr>
                    <td><?=$this->getTrans('certificateCountry') ?></td>
                    <td><?=$this->get('certificate')['subject']['C'] ?></td>
                </tr>
                <tr>
                    <td><?=$this->getTrans('certificateCommonName') ?></td>
                    <td><?=$this->get('certificate')['subject']['CN'] ?></td>
                </tr>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <?=$this->getTrans('certificateMissing') ?>
<?php endif; ?>
<?php if ($this->get('pqcCertificate') != null): ?>
    <h2><?=$this->getTrans('pqcCertificate') ?></h2>
    <div class="table-responsive">
        <table class="table table-hover table-striped">
            <colgroup>
                <col class="col-xl-2">
                <col>
            </colgroup>
            <thead>
                <tr>
                    <th><?=$this->getTrans('property') ?></th>
                    <th><?=$this->getTrans('value') ?></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?=$this->getTrans('pqcSupport') ?></td>
                    <td>
                        <?php if ($this->get('pqcSupported') === true): ?>
                            <span class="text-success"><?=$this->getTrans('pqcSupportYes') ?></span>
                        <?php else: ?>
                            <span class="text-danger"><?=$this->getTrans('pqcSupportNo') ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td><?=$this->getTrans('certificateValidFrom') ?></td>
                    <td>
                        <?php if ($this->get('pqcCertificate')['validFrom_time_t'] <= time()): ?>
                            <span class="text-success"><?=gmdate($this->getTrans('certificateDateFormat'), $this->get('pqcCertificate')['validFrom_time_t']) ?></span>
                        <?php else: ?>
                            <span class="text-danger"><?=gmdate($this->getTrans('certificateDateFormat'), $this->get('pqcCertificate')['validFrom_time_t']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td><?=$this->getTrans('certificateValidTo') ?></td>
                    <td>
                        <?php if ($this->get('pqcCertificate')['validTo_time_t'] >= time()): ?>
                            <span class="text-success"><?=gmdate($this->getTrans('certificateDateFormat'), $this->get('pqcCertificate')['validTo_time_t']) ?></span>
                        <?php else: ?>
                            <span class="text-danger"><?=gmdate($this->getTrans('certificateDateFormat'), $this->get('pqcCertificate')['validTo_time_t']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td><?=$this->getTrans('certificateKeyType') ?></td>
                    <td>
                        <?php if ($this->get('pqcCertificateKeyType') === 'ML-DSA-87'): ?>
                            <span class="text-success"><?=$this->get('pqcCertificateKeyType') ?></span>
                        <?php else: ?>
                            <span class="text-danger"><?=$this->get('pqcCertificateKeyType') ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td><?=$this->getTrans('certificateKeySize') ?></td>
                    <td>
                        <?php if ($this->get('pqcCertificateKeyType') === 'ML-DSA-87' && $this->get('pqcCertificateKeySize') == 20736): ?>
                            <span class="text-success"><?=$this->get('pqcCertificateKeySize') . $this->getTrans('bit') ?></span>
                        <?php elseif ($this->get('pqcCertificateKeySize') > 0): ?>
                            <span class="text-danger"><?=$this->get('pqcCertificateKeySize') . $this->getTrans('bit') ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td><?=$this->getTrans('certificateDigest') . ' (SHA-1)' ?></td>
                    <td><?=$this->get('pqcCertificateDigest') ?></td>
                </tr>
                <tr>
                    <td><?=$this->getTrans('certificateDigest') . ' (SHA-256)' ?></td>
                    <td><?=$this->get('pqcCertificateDigestSHA256') ?></td>
                </tr>
                <tr>
                    <td><?=$this->getTrans('certificateCountry') ?></td>
                    <td><?=$this->get('pqcCertificate')['subject']['C'] ?></td>
                </tr>
                <tr>
                    <td><?=$this->getTrans('certificateCommonName') ?></td>
                    <td><?=$this->get('pqcCertificate')['subject']['CN'] ?></td>
                </tr>
            </tbody>
        </table>
    </div>
<?php elseif ($this->get('pqcCertificateMissing') == true): ?>
    <h2><?=$this->getTrans('pqcCertificate') ?></h2>
    <?=$this->getTrans('pqcCertificateMissing') ?>
<?php endif; ?>

<?=$this->getDialog('infoModal', $this->getTrans('info'), $this->getTrans('certificateInfoText')) ?>
