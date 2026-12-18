<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Ilch;

use Ilch\Config\File;
use Modules\Admin\Mappers\Box as BoxMapper;
use Modules\Admin\Models\Box as BoxModel;
use Modules\Admin\Mappers\Module as ModuleMapper;
use Modules\Admin\Models\Module as ModuleModel;

class Transfer
{
    private const PQC_SIG_SUFFIX = '.mldsa87.sig';

    private const MLDASA87_SIG_LENGTH = 4627;

    private const PQC_PROBE_FILE = 'pqc-probe.json';

    protected $transferUrl;

    /**
     * @deprecated Unused since 2.2.23: the transfer uses url_get_contents()
     * instead of a cURL handle, so no cURL options are stored anymore. Will
     * be removed in a future version.
     */
    protected array $curlOpt = [];

    protected ?array $versions = null;

    protected string $versionNow;

    protected string $newVersion;

    protected string $zipSavePath;

    protected string $zipFile;

    protected string $zipFileName;

    protected string $zipSigFile;

    protected string $zipSigFileName;

    protected string $downloadUrl;

    protected string $downloadSignatureUrl;

    protected string $zipPqcSigFile;

    protected string $zipPqcSigFileName;

    protected array $content = [];

    protected array $missingRequirements = [];

    private ?bool $supportsPqc = null;

    private ?string $pqcCertFile = null;

    private ?string $certFile = null;

    /**
     * Sets the TransferUrl.
     *
     * @param string $url
     * @return string
     */
    public function setTransferUrl(string $url)
    {
        return $this->transferUrl = $url;
    }

    /**
     * Gets the TransferUrl.
     *
     * @return string
     */
    public function getTransferUrl()
    {
        return $this->transferUrl;
    }

    /**
     * Sets the ZipFile.
     *
     * @return string
     * @param string $path
     */
    public function setZipFile(string $path): string
    {
        return $this->zipFile = $path;
    }

    /**
     * Gets the ZipFile.
     *
     * @return string
     */
    public function getZipFile(): string
    {
        return $this->zipFile;
    }

    /**
     * Sets the ZipFileName.
     *
     * @return string
     * @param string $name
     */
    public function setZipFileName(string $name): string
    {
        return $this->zipFileName = $name;
    }

    /**
     * Gets the ZipFileName.
     *
     * @return string
     */
    public function getZipFileName(): string
    {
        return $this->zipFileName;
    }

    /**
     * Sets the ZipFilePath.
     *
     * @return string
     * @param string $path
     */
    public function setZipSavePath(string $path): string
    {
        return $this->zipSavePath = $path;
    }

    /**
     * Gets the ZipSavePath.
     *
     * @return string
     */
    public function getZipSavePath(): string
    {
        return $this->zipSavePath;
    }

    /**
     * USE IT AFTER newVersionFound()
     * Sets the DownloadUrl.
     *
     * @param string $url
     * @return string
     */
    public function setDownloadUrl(string $url): string
    {
        $this->zipFileName = basename($url);
        $this->zipFile = $this->zipSavePath . $this->zipFileName;
        return $this->downloadUrl = $url;
    }

    /**
     * USE IT AFTER newVersionFound()
     * Gets the DownloadUrl.
     *
     * @return string
     */
    public function getDownloadUrl(): string
    {
        return $this->downloadUrl;
    }

    /**
     * USE IT AFTER newVersionFound()
     * Sets the DownloadSignatureUrl.
     *
     * @param string $url
     * @return string
     */
    public function setDownloadSignatureUrl(string $url): string
    {
        $this->zipSigFileName = basename($url);
        $this->zipSigFile = $this->zipSavePath . $this->zipSigFileName;
        $this->zipPqcSigFileName = $this->toPqcSignatureName($this->zipSigFileName);
        $this->zipPqcSigFile = $this->zipSavePath . $this->zipPqcSigFileName;
        return $this->downloadSignatureUrl = $url;
    }

    /**
     * USE IT AFTER newVersionFound()
     * Gets the DownloadSignatureUrl.
     *
     * @return string
     */
    public function getDownloadSignatureUrl(): string
    {
        return $this->downloadSignatureUrl;
    }

    /**
     * USE IT AFTER newVersionFound()
     * Gets the DownloadPqcSignatureUrl.
     *
     * @return string
     */
    public function getPqcSignatureUrl(): string
    {
        return $this->toPqcSignatureName($this->getDownloadSignatureUrl());
    }

    /**
     * Replaces the trailing '.sig' of a signature file name or URL by the
     * ML-DSA-87 signature suffix '.mldsa87.sig'.
     *
     * @param string $name
     * @return string
     */
    private function toPqcSignatureName(string $name): string
    {
        if (str_ends_with($name, '.sig')) {
            return substr($name, 0, -4) . self::PQC_SIG_SUFFIX;
        }

        return $name . self::PQC_SIG_SUFFIX;
    }

    /**
     * Sets the VersionNow.
     *
     * @return string
     * @param string $versionNow
     */
    public function setVersionNow(string $versionNow): string
    {
        return $this->versionNow = $versionNow;
    }

    /**
     * Gets the VersionNow.
     *
     * @return string
     */
    public function getVersionNow(): string
    {
        return $this->versionNow;
    }

    /**
     * Sets the NewVersion.
     *
     * @return string
     * @param string $version
     */
    public function setNewVersion(string $version): string
    {
        return $this->newVersion = $version;
    }

    /**
     * Gets the NewVersion.
     *
     * @return string
     */
    public function getNewVersion(): string
    {
        return $this->newVersion;
    }

    /**
     * Sets the Content.
     *
     * @return string[]
     * @param string[] $content
     */
    public function setContent(array $content): array
    {
        return $this->content = $content;
    }

    /**
     * Gets the Content.
     *
     * @return string[]
     */
    public function getContent(): array
    {
        return $this->content;
    }

    /**
     * Gets the content of missingRequirements.
     *
     * @return array
     */
    public function getMissingRequirements(): array
    {
        return $this->missingRequirements;
    }

    /**
     * Gets the ilch versions.
     *
     * @param bool $force Bypass the shared cache and fetch fresh from the update server.
     * @return array|null associative array or null on failure.
     * @since 2.0.0
     * @since 2.2.3 Returns an associative array or null on failure.
     * @since 2.2.23 Uses url_get_contents() and caches the decoded result.
     */
    public function getVersions(bool $force = false): ?array
    {
        if ($this->versions !== null) {
            return $this->versions;
        }

        $result = url_get_contents($this->transferUrl, true, $force);

        if (!is_string($result) || $result === '') {
            return null;
        }

        $decoded = json_decode($result, true);

        if (!is_array($decoded)) {
            return null;
        }

        $this->versions = $decoded;

        return $this->versions;
    }

    /**
     * Gets all versions and checks if there is a new version available.
     *
     * @return bool
     */
    public function newVersionFound(): bool
    {
        $versionsList = $this->getVersions();

        foreach ($versionsList ?? [] as $version => $details) {
            if (version_compare(preg_replace('/\s+/', '', $version), $this->versionNow, '>')) {
                $this->newVersion = trim(preg_replace('/\s\s+/', '', $version), " \f\n\r\t\v\x00");
                $this->checkRequirements($details);
                return true;
            }
        }

        return false;
    }

    /**
     * Check the requirements for the update.
     * Writes missing requirements to the 'missingRequirements' property.
     *
     * @param mixed $requirements
     * @return bool
     */
    public function checkRequirements($requirements): bool
    {
        if (!empty($requirements['phpVersion']) && !version_compare(PHP_VERSION, $requirements['phpVersion'], '>=')) {
            $this->missingRequirements['phpVersion'] = $requirements['phpVersion'];
        }

        if (!empty($requirements['mysqlVersion']) || !empty($requirements['mariadbVersion'])) {
            $fileConfig = new File();
            $fileConfig->loadConfigFromFile(CONFIG_PATH . '/config.php');
            $hostParts = explode(':', $fileConfig->get('dbHost'));
            $port = (!empty($hostParts[1])) ? $hostParts[1] : null;
            $dbLinkIdentifier = mysqli_connect($fileConfig->get('dbHost'), $fileConfig->get('dbUser'), $fileConfig->get('dbPassword'), null, $port);

            if (strpos(mysqli_get_server_info($dbLinkIdentifier), 'MariaDB') !== false) {
                if (!version_compare(mysqli_get_server_info($dbLinkIdentifier), $requirements['mariadbVersion'], '>=')) {
                    $this->missingRequirements['mariadbVersion'] = $requirements['mariadbVersion'];
                }
            } elseif (!version_compare(mysqli_get_server_info($dbLinkIdentifier), $requirements['mysqlVersion'], '>=')) {
                $this->missingRequirements['mysqlVersion'] = $requirements['mysqlVersion'];
            }
        }

        if (!empty($requirements['phpExtensions'])) {
            $this->missingRequirements['phpExtensions'] = [];
            foreach ($requirements['phpExtensions'] as $extension) {
                if (!extension_loaded($extension)) {
                    $this->missingRequirements['phpExtensions'][] = $extension;
                }
            }
        }

        return empty($this->missingRequirements);
    }

    /**
     * BC stub for the old cURL-based implementation.
     *
     * @deprecated No-op since 2.2.23: the transfer uses url_get_contents()
     * instead of a cURL handle, so there is no handle to set options on.
     * cURL options are configured inside url_get_contents() and cannot be
     * set per call anymore. Will be removed in a future version.
     *
     * @param int $opt
     * @param mixed $param
     * @return $this
     */
    public function setCurlOpt(int $opt, $param): Transfer
    {
        return $this;
    }

    /**
     * Download ilch update, module or layout and the signature file for that file.
     *
     * @return bool
     */
    public function save(): bool
    {
        $verified = false;

        try {
            $newUpdate = url_get_contents($this->downloadUrl, false, true);
            if (!is_dir($this->zipSavePath)) {
                mkdir($this->zipSavePath);
            }
            $dlHandler = fopen($this->zipFile, 'wb');
            fwrite($dlHandler, $newUpdate);
            fclose($dlHandler);

            $newUpdate = url_get_contents($this->downloadSignatureUrl, false, true);
            $dlHandler = fopen($this->zipSigFile, 'wb');
            fwrite($dlHandler, $newUpdate);
            fclose($dlHandler);

            $pqcSignature = null;
            if ($this->supportsPqc()) {
                // A valid ML-DSA-87 signature is mandatory on PQC capable
                // hosts; there is no RSA-only fallback (fail closed).
                $pqcSignature = url_get_contents($this->getPqcSignatureUrl(), false, true);

                if (!is_string($pqcSignature) || !$this->isMlDsa87Signature($pqcSignature)) {
                    return false;
                }

                file_put_contents($this->zipPqcSigFile, $pqcSignature);
            }

            $signature = file_get_contents($this->zipSigFile);
            $pubKeyfile = $this->getCertFile();
            $verified = $this->verifyFile($pubKeyfile, $this->zipFile, $signature, $pqcSignature);
        } finally {
            if (!$verified) {
                // Verification failed or the download was interrupted.
                // Drop the potentially bad / incomplete files.
                if (is_file($this->zipFile)) {
                    unlink($this->zipFile);
                }
                if (is_file($this->zipSigFile)) {
                    unlink($this->zipSigFile);
                }
                if (is_file($this->zipPqcSigFile)) {
                    unlink($this->zipPqcSigFile);
                }
            }
        }

        return $verified;
    }

    /**
     * Verify file.
     *
     * @param string $pubKeyfile
     * @param string $file
     * @param string $signature
     * @param string|null $pqcSignature Raw ML-DSA-87 signature over the same SHA-512
     *                                  digest; null means RSA verification only.
     * @return bool
     */
    public function verifyFile(string $pubKeyfile, string $file, string $signature, ?string $pqcSignature = null): bool
    {
        $digest = hash_file('sha512', $file);

        if (!$this->verifyRsa4096($digest, $signature, $pubKeyfile)) {
            return false;
        }

        if ($pqcSignature === null) {
            return true;
        }

        return $this->verifyMlDsa87($digest, $pqcSignature);
    }

    /**
     * Verify the RSA-4096 signature (legacy path, kept verbatim).
     *
     * @param string $digest
     * @param string $signature
     * @param string $pubKeyfile
     * @return bool
     */
    private function verifyRsa4096(string $digest, string $signature, string $pubKeyfile): bool
    {
        $pubkey = openssl_pkey_get_public(file_get_contents($pubKeyfile));
        openssl_public_decrypt($signature, $decrypted_digest, $pubkey);

        return $digest == $decrypted_digest;
    }

    /**
     * Verify the ML-DSA-87 signature (non-prehashed, no context string).
     *
     * @param string $digest
     * @param string $pqcSignature
     * @return bool
     */
    public function verifyMlDsa87(string $digest, string $pqcSignature): bool
    {
        $certFile = $this->getPqcCertFile();

        if (!is_file($certFile)) {
            return false;
        }

        $pubkey = openssl_pkey_get_public(file_get_contents($certFile));

        if ($pubkey === false) {
            return false;
        }

        return openssl_verify($digest, $pqcSignature, $pubkey, 0) === 1;
    }

    /**
     * Check if the current host supports ML-DSA-87 verification.
     * Requires PHP >= 8.4 built against OpenSSL >= 3.5; additionally a
     * known-answer test (certificate/pqc-probe.json) proves that the
     * openssl extension can actually load and verify ML-DSA-87 keys.
     *
     * @return bool
     */
    public function supportsPqc(): bool
    {
        if ($this->supportsPqc !== null) {
            return $this->supportsPqc;
        }

        if (PHP_VERSION_ID < 80400 || OPENSSL_VERSION_NUMBER < 0x30500000) {
            return $this->supportsPqc = false;
        }

        $probeFile = ROOT_PATH . '/certificate/' . self::PQC_PROBE_FILE;

        if (!is_file($probeFile)) {
            return $this->supportsPqc = false;
        }

        $probe = json_decode(file_get_contents($probeFile), true);

        if (!is_array($probe)) {
            return $this->supportsPqc = false;
        }

        $pubkey = openssl_pkey_get_public($probe['publicKey'] ?? '');

        if ($pubkey === false) {
            return $this->supportsPqc = false;
        }

        $signature = base64_decode($probe['signature'] ?? '', true);

        if ($signature === false) {
            return $this->supportsPqc = false;
        }

        return $this->supportsPqc = openssl_verify($probe['digest'] ?? '', $signature, $pubkey, 0) === 1;
    }

    /**
     * Gets the RSA-4096 certificate file.
     *
     * @return string
     */
    public function getCertFile(): string
    {
        return $this->certFile ?? ROOT_PATH . '/certificate/Certificate.crt';
    }

    /**
     * Sets the RSA-4096 certificate file (test seam).
     *
     * @param string $certFile
     * @return string
     */
    public function setCertFile(string $certFile): string
    {
        return $this->certFile = $certFile;
    }

    /**
     * Sets the ML-DSA-87 capability flag (test seam, bypasses the host
     * capability check of supportsPqc()).
     *
     * @param bool $supports
     * @return bool
     */
    public function setSupportsPqc(bool $supports): bool
    {
        return $this->supportsPqc = $supports;
    }

    /**
     * Gets the ML-DSA-87 certificate file.
     *
     * @return string
     */
    public function getPqcCertFile(): string
    {
        return $this->pqcCertFile ?? ROOT_PATH . '/certificate/Certificate.pqc.crt';
    }

    /**
     * Sets the ML-DSA-87 certificate file (test seam).
     *
     * @param string $certFile
     * @return string
     */
    public function setPqcCertFile(string $certFile): string
    {
        return $this->pqcCertFile = $certFile;
    }

    /**
     * Check if the given data has the exact length of an ML-DSA-87 signature.
     *
     * @param string $data
     * @return bool
     */
    public function isMlDsa87Signature(string $data): bool
    {
        return strlen($data) === self::MLDASA87_SIG_LENGTH;
    }

    /**
     * Validate certificate.
     *
     * @param string $certificate
     * @return bool
     */
    public function validateCert(string $certificate): bool
    {
        if (!is_file($certificate)) {
            return false;
        }

        $public_key = file_get_contents($certificate);
        $certinfo = openssl_x509_parse($public_key);
        $validTo = $certinfo['validTo_time_t'];

        return ($validTo >= time());
    }

    /**
     * Check if it would be possible to write the changed files
     * of the zip file to their destination.
     *
     * @param string $pathZipFile
     * @return array|bool
     */
    public function checkIfDestinationIsWritable(string $pathZipFile)
    {
        $zip = new \ZipArchive();

        if ($zip->open($pathZipFile) !== true) {
            return false;
        }

        $notWritable = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $path = ROOT_PATH . '/' . $zip->getNameIndex($i);

            if (file_exists($path) && !is_writable($path)) {
                $notWritable[] = $path;
            }
        }

        $zip->close();
        return $notWritable;
    }

    /**
     * Update ilch, a module or a layout.
     *
     * @param string $installedVersion
     * @return bool
     */
    public function update(string $installedVersion): bool
    {
        @set_time_limit(300);
        $zip = new \ZipArchive();
        $content = [];
        $zipOpened = false;

        try {
            // Check if file is potentially damaged or manipulated.
            $pqcSignature = null;
            if ($this->supportsPqc()) {
                // An ML-DSA-87 signature is mandatory on PQC capable hosts;
                // there is no RSA-only fallback (fail closed).
                $pqcSignature = is_file($this->zipPqcSigFile) ? file_get_contents($this->zipPqcSigFile) : false;

                if (!is_string($pqcSignature) || !$this->isMlDsa87Signature($pqcSignature)) {
                    $content[] = 'Verification failed. Dropped the potentially damaged or manipulated files.';
                    return false;
                }
            }

            if (!$this->verifyFile($this->getCertFile(), $this->zipFile, file_get_contents($this->zipSigFile), $pqcSignature)) {
                $content[] = 'Verification failed. Dropped the potentially damaged or manipulated files.';
                return false;
            }

            $res = $zip->open($this->zipFile);

            if ($res !== true) {
                $content[] = 'Failed to open update file.';
                return false;
            }

            $zipOpened = true;

            // Check if it would be possible to write the changed files.
            $notWritable = $this->checkIfDestinationIsWritable($this->zipFile);

            if ($notWritable === false) {
                return false;
            }

            if (!empty($notWritable)) {
                $content[] = 'Some files/directories seem to be not writable:';
                foreach ($notWritable as $path) {
                    $content[] = $path;
                }

                return false;
            }

            $availableConfigs = [];

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $thisFileName = $zip->getNameIndex($i);
                $thisFileDir = \dirname($thisFileName);

                if (!is_dir(ROOT_PATH . '/' . $thisFileDir)) {
                    $content[] = 'New directory: ' . $thisFileDir;
                }

                if (!is_dir(ROOT_PATH . '/' . $thisFileName)) {
                    $content[] = 'New file: ' . $thisFileName;
                }
                $success = $zip->extractTo(ROOT_PATH, [$thisFileName]);

                if (!$success) {
                    $content[] = 'Error writing new file: ' . $thisFileName;
                    return false;
                }

                // Invalidate opcache after file is written.
                if (str_ends_with(strtolower($thisFileName), '.php')) {
                    $targetPath = rtrim(ROOT_PATH, '/') . '/' . ltrim($thisFileName, '/');
                    invalidateOpcache($targetPath, true);
                }

                // Execute getUpdate() in config.php if needed.
                if ($thisFileName == $thisFileDir . '/config.php') {
                    $targetPath = rtrim(ROOT_PATH, '/') . '/' . ltrim($thisFileName, '/');
                    include $targetPath;

                    $configClass = str_replace(['.php', 'application', '/'], ['', '', "\\"], $thisFileName);
                    if (class_exists($configClass)) {
                        $config = new $configClass();

                        if (method_exists($config, 'getUpdate')) {
                            $availableConfigs[] = $config;
                        }
                    }
                }
            }

            foreach ($availableConfigs as $config) {
                $content[] = $config->getUpdate($installedVersion);
            }

            return true;
        } finally {
            $this->setContent($content);
            if ($zipOpened) {
                $zip->close();
            }
            unlink($this->zipFile);
            unlink($this->zipSigFile);
            if (is_file($this->zipPqcSigFile)) {
                unlink($this->zipPqcSigFile);
            }
        }
    }

    /**
     * Install a module or layout.
     *
     * @return bool
     */
    public function install(): bool
    {
        $zip = new \ZipArchive();
        $content = [];
        $zipOpened = false;

        try {
            if ($zip->open($this->zipFile) !== true) {
                return false;
            }

            $zipOpened = true;
            $zip->extractTo(ROOT_PATH);

            $availableConfigs = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $thisFileName = $zip->getNameIndex($i);
                $thisFileDir = dirname($thisFileName);
                //If we need to run commands, then do it.
                if ($thisFileName == $thisFileDir . '/config.php') {
                    invalidateOpcache($thisFileName, true);
                    include $thisFileName;
                    $configClass = str_replace(['.php', 'application', '/'], ['', '', "\\"], $thisFileName);
                    if (class_exists($configClass)) {
                        $config = new $configClass();
                        if (method_exists($config, 'install')) {
                            $availableConfigs[] = $config;

                            // Skip module related stuff if this is a layout install.
                            if (strpos($thisFileName, 'application/modules/') === false) {
                                continue;
                            }

                            $moduleMapper = new ModuleMapper();
                            $moduleModel = new ModuleModel();
                            $moduleModel->setByArray($config->config);

                            $moduleMapper->save($moduleModel);

                            if (isset($config->config['boxes'])) {
                                $boxMapper = new BoxMapper();
                                $boxModel = new BoxModel();

                                $boxModel->setModule($config->config['key']);
                                foreach ($config->config['boxes'] as $key => $value) {
                                    $boxModel->addContent($key, $value);
                                }
                                $boxMapper->install($boxModel);
                            }
                        }
                    }
                }
            }

            foreach ($availableConfigs as $config) {
                $content[] = $config->install();
            }

            return true;
        } finally {
            $this->setContent($content);
            if ($zipOpened) {
                $zip->close();
            }
            unlink($this->zipFile);
            unlink($this->zipSigFile);
            if (is_file($this->zipPqcSigFile)) {
                unlink($this->zipPqcSigFile);
            }
        }
    }
}
