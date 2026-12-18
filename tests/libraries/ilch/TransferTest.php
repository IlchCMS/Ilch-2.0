<?php

/**
 * @package ilch_phpunit
 */

namespace Ilch;

use PHPUnit\Ilch\TestCase;

/**
 * Tests for the Transfer class, focusing on signature verification:
 * the legacy RSA-4096 fallback and the new ML-DSA-87 path.
 *
 * The ML-DSA-87 tests are skipped on hosts without ML-DSA support
 * (requires PHP >= 8.4 built against OpenSSL >= 3.5, e.g. the Vagrant guest).
 *
 * @package ilch_phpunit
 */
class TransferTest extends TestCase
{
    protected Transfer $transfer;

    protected string $tempDir;

    public function setUp(): void
    {
        parent::setUp();

        if (!defined('ROOT_PATH')) {
            define('ROOT_PATH', buildPath(__DIR__, '..', '..', '..'));
        }

        $this->tempDir = buildPath(sys_get_temp_dir(), 'ilch_test_transfer_' . uniqid('', true));
        mkdir($this->tempDir);

        $this->transfer = new Transfer();
    }

    public function tearDown(): void
    {
        unset($this->transfer);

        parent::tearDown();

        if (is_dir($this->tempDir)) {
            removeDir($this->tempDir);
        }
    }

    /**
     * Creates a fixture file with fixed content and returns its path.
     *
     * @return string
     */
    private function createFixtureFile(): string
    {
        $file = $this->tempDir . '/fixture.bin';
        file_put_contents($file, "ilch transfer test fixture\n");

        return $file;
    }

    /**
     * Creates an ephemeral RSA-4096 keypair and writes the public key to a
     * file, mirroring the update server signing scheme.
     *
     * @return array{0: string, 1: mixed} [public key file, private key]
     */
    private function createRsaKeyPair(): array
    {
        $key = openssl_pkey_new(['private_key_bits' => 4096, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        self::assertNotFalse($key);

        $details = openssl_pkey_get_details($key);
        self::assertNotFalse($details);
        self::assertSame(4096, $details['bits']);
        self::assertTrue(isset($details['rsa']));

        $pubKeyFile = $this->tempDir . '/pub.pem';
        file_put_contents($pubKeyFile, $details['key']);

        return [$pubKeyFile, $key];
    }

    /**
     * Signs a file the way the update server does: PKCS#1 v1.5 over the
     * 128-character lowercase hex SHA-512 digest string.
     *
     * @param mixed $key
     * @param string $file
     * @return string
     */
    private function signFileForRsa(mixed $key, string $file): string
    {
        $digest = hash_file('sha512', $file);
        self::assertSame(128, strlen($digest));

        $signature = '';
        self::assertTrue(openssl_private_encrypt($digest, $signature, $key, OPENSSL_PKCS1_PADDING));

        return $signature;
    }

    /**
     * Tests the legacy RSA-4096 verification path via verifyFile().
     *
     * @return void
     */
    public function testVerifyFileRsaValidSignature()
    {
        $file = $this->createFixtureFile();
        [$pubKeyFile, $key] = $this->createRsaKeyPair();
        $signature = $this->signFileForRsa($key, $file);

        self::assertTrue($this->transfer->verifyFile($pubKeyFile, $file, $signature));
        // The new optional PQC parameter must default to null (RSA only).
        self::assertTrue($this->transfer->verifyFile($pubKeyFile, $file, $signature, null));
    }

    /**
     * Tests that a tampered file fails RSA verification.
     *
     * @return void
     */
    public function testVerifyFileRsaTamperedFile()
    {
        $file = $this->createFixtureFile();
        [$pubKeyFile, $key] = $this->createRsaKeyPair();
        $signature = $this->signFileForRsa($key, $file);

        file_put_contents($file, 'tampered' . file_get_contents($file));

        self::assertFalse($this->transfer->verifyFile($pubKeyFile, $file, $signature));
    }

    /**
     * Tests that a corrupted RSA signature fails verification.
     *
     * @return void
     */
    public function testVerifyFileRsaCorruptSignature()
    {
        $file = $this->createFixtureFile();
        [$pubKeyFile, $key] = $this->createRsaKeyPair();
        $signature = $this->signFileForRsa($key, $file);
        $signature = strrev($signature);

        self::assertFalse($this->transfer->verifyFile($pubKeyFile, $file, $signature));
    }

    /**
     * Tests that a valid RSA signature does not mask an invalid ML-DSA-87
     * signature (fail-closed, no degradation to RSA only).
     *
     * @return void
     */
    public function testVerifyFileInvalidPqcSignatureFailsClosed()
    {
        $file = $this->createFixtureFile();
        [$pubKeyFile, $key] = $this->createRsaKeyPair();
        $signature = $this->signFileForRsa($key, $file);

        $probe = $this->getPqcProbe();
        $pubKeyFilePqc = $this->tempDir . '/pqc-pub.pem';
        file_put_contents($pubKeyFilePqc, $probe['publicKey']);
        $this->transfer->setPqcCertFile($pubKeyFilePqc);

        $garbagePqcSignature = str_repeat('A', 4627);

        self::assertFalse(
            $this->transfer->verifyFile($pubKeyFile, $file, $signature, $garbagePqcSignature)
        );
    }

    /**
     * Tests the ML-DSA-87 known answer from certificate/pqc-probe.json.
     * Skipped on hosts without ML-DSA support.
     *
     * @return void
     */
    public function testVerifyMlDsa87KnownAnswer()
    {
        if (!$this->transfer->supportsPqc()) {
            self::markTestSkipped('ML-DSA-87 is not supported on this host.');
        }

        $probe = $this->getPqcProbe();
        $pubKeyFilePqc = $this->tempDir . '/pqc-pub.pem';
        file_put_contents($pubKeyFilePqc, $probe['publicKey']);
        $this->transfer->setPqcCertFile($pubKeyFilePqc);

        $pqcSignature = base64_decode($probe['signature']);
        self::assertSame(4627, strlen($pqcSignature));

        self::assertTrue($this->transfer->verifyMlDsa87($probe['digest'], $pqcSignature));
        self::assertFalse($this->transfer->verifyMlDsa87(hash('sha512', 'tampered'), $pqcSignature));
    }

    /**
     * Tests that verifyMlDsa87 fails closed when the certificate is missing.
     *
     * @return void
     */
    public function testVerifyMlDsa87MissingCertFailsClosed()
    {
        $this->transfer->setPqcCertFile($this->tempDir . '/does-not-exist.pem');

        self::assertFalse($this->transfer->verifyMlDsa87('some-digest', 'some-signature'));
    }

    /**
     * Tests isMlDsa87Signature() with valid and invalid lengths.
     *
     * @dataProvider dpForTestIsMlDsa87Signature
     * @param string $data
     * @param bool $expected
     * @return void
     */
    public function testIsMlDsa87Signature(string $data, bool $expected)
    {
        self::assertSame($expected, $this->transfer->isMlDsa87Signature($data));
    }

    /**
     * @return array
     */
    public static function dpForTestIsMlDsa87Signature(): array
    {
        return [
            'valid length' => [str_repeat('A', 4627), true],
            'empty string' => ['', false],
            'html 404 body' => ['<!DOCTYPE html><html><body>404 Not Found</body></html>', false],
            'one byte short' => [str_repeat('A', 4626), false],
            'one byte long' => [str_repeat('A', 4628), false],
        ];
    }

    /**
     * Tests the derivation of the ML-DSA-87 signature URL from the RSA
     * signature URL.
     *
     * @dataProvider dpForTestGetPqcSignatureUrl
     * @param string $signatureUrl
     * @param string $expected
     * @return void
     */
    public function testGetPqcSignatureUrl(string $signatureUrl, string $expected)
    {
        $this->transfer->setZipSavePath($this->tempDir);
        $this->transfer->setDownloadSignatureUrl($signatureUrl);

        self::assertSame($expected, $this->transfer->getPqcSignatureUrl());
    }

    /**
     * @return array
     */
    public static function dpForTestGetPqcSignatureUrl(): array
    {
        return [
            'update signature url' => [
                'https://updates.example.com/updates/Master-2.2.3.zip-signature.sig',
                'https://updates.example.com/updates/Master-2.2.3.zip-signature.mldsa87.sig',
            ],
            'module signature url' => [
                'https://updates.example.com/modules/gallery.zip-signature.sig',
                'https://updates.example.com/modules/gallery.zip-signature.mldsa87.sig',
            ],
            'url without .sig suffix' => [
                'https://updates.example.com/files/gallery.zip',
                'https://updates.example.com/files/gallery.zip.mldsa87.sig',
            ],
        ];
    }

    /**
     * Tests the ML-DSA-87 certificate file getter/setter.
     *
     * @return void
     */
    public function testPqcCertFileGetterSetter()
    {
        self::assertSame(
            ROOT_PATH . '/certificate/Certificate.pqc.crt',
            $this->transfer->getPqcCertFile()
        );

        self::assertSame('/custom/path.crt', $this->transfer->setPqcCertFile('/custom/path.crt'));
        self::assertSame('/custom/path.crt', $this->transfer->getPqcCertFile());
    }

    /**
     * Tests that supportsPqc() matches the host capability.
     *
     * @return void
     */
    public function testSupportsPqc()
    {
        $expected = PHP_VERSION_ID >= 80400 && OPENSSL_VERSION_NUMBER >= 0x30500000;

        if (!$expected) {
            self::assertFalse($this->transfer->supportsPqc());
        } else {
            self::assertTrue($this->transfer->supportsPqc());
        }

        // The result must be cached (second call returns the same value).
        self::assertSame($expected, $this->transfer->supportsPqc());
    }

    /**
     * Tests that save() drops all downloaded files when verification fails,
     * including a pre-existing ML-DSA-87 signature file.
     *
     * @return void
     */
    public function testSaveFailsAndCleansUpFiles()
    {
        $file = $this->createFixtureFile();

        $this->transfer->setZipSavePath($this->tempDir . '/');
        $this->transfer->setDownloadUrl('file://' . $file);
        $this->transfer->setDownloadSignatureUrl('file://' . $file . '-signature.sig');

        // Invalid RSA signature (not signed with the update server key).
        file_put_contents($file . '-signature.sig', str_repeat('x', 256));
        // Simulate a leftover ML-DSA-87 signature file.
        file_put_contents($file . '-signature.mldsa87.sig', str_repeat('y', 4627));

        self::assertFalse($this->transfer->save());

        self::assertFileDoesNotExist($this->tempDir . '/fixture.bin');
        self::assertFileDoesNotExist($file . '-signature.sig');
        self::assertFileDoesNotExist($file . '-signature.mldsa87.sig');
    }

    /**
     * Tests that update() re-verifies and drops all files when verification
     * fails, including a leftover ML-DSA-87 signature file.
     *
     * @return void
     */
    public function testUpdateFailsAndCleansUpFiles()
    {
        $file = $this->createFixtureFile();
        $zipFile = $this->tempDir . '/update.zip';
        copy($file, $zipFile);

        // The local file names are derived from the download URLs.
        $this->transfer->setZipSavePath($this->tempDir . '/');
        $this->transfer->setDownloadUrl('file://' . $zipFile);
        $this->transfer->setDownloadSignatureUrl('file://' . $zipFile . '-signature.sig');

        // Invalid RSA signature (not signed with the update server key).
        file_put_contents($zipFile . '-signature.sig', str_repeat('x', 256));
        // Simulate a leftover ML-DSA-87 signature file.
        file_put_contents($zipFile . '-signature.mldsa87.sig', str_repeat('y', 4627));

        self::assertFalse($this->transfer->update('2.2.2'));

        self::assertFileDoesNotExist($zipFile);
        self::assertFileDoesNotExist($this->tempDir . '/update.zip-signature.sig');
        self::assertFileDoesNotExist($this->tempDir . '/update.zip-signature.mldsa87.sig');

        self::assertContains(
            'Verification failed. Dropped the potentially damaged or manipulated files.',
            $this->transfer->getContent()
        );
    }

    /**
     * Tests that save() fails closed when the host supports ML-DSA-87 but no
     * ML-DSA-87 signature is available (no RSA-only fallback).
     *
     * @return void
     */
    public function testSaveFailsWhenPqcSignatureMissing()
    {
        $file = $this->createFixtureFile();

        $this->transfer->setSupportsPqc(true);
        $this->transfer->setZipSavePath($this->tempDir . '/');
        $this->transfer->setDownloadUrl('file://' . $file);
        $this->transfer->setDownloadSignatureUrl('file://' . $file . '-signature.sig');

        file_put_contents($file . '-signature.sig', str_repeat('x', 256));

        self::assertFalse($this->transfer->save());

        self::assertFileDoesNotExist($this->tempDir . '/fixture.bin');
        self::assertFileDoesNotExist($file . '-signature.sig');
    }

    /**
     * Tests that save() fails closed when the host supports ML-DSA-87 but
     * the ML-DSA-87 signature has a wrong length (no RSA-only fallback).
     *
     * @return void
     */
    public function testSaveFailsWhenPqcSignatureWrongLength()
    {
        $file = $this->createFixtureFile();

        $this->transfer->setSupportsPqc(true);
        $this->transfer->setZipSavePath($this->tempDir . '/');
        $this->transfer->setDownloadUrl('file://' . $file);
        $this->transfer->setDownloadSignatureUrl('file://' . $file . '-signature.sig');

        file_put_contents($file . '-signature.sig', str_repeat('x', 256));
        // Simulate a 404 HTML body or any other truncated data.
        file_put_contents($file . '-signature.mldsa87.sig', str_repeat('y', 4626));

        self::assertFalse($this->transfer->save());

        self::assertFileDoesNotExist($this->tempDir . '/fixture.bin');
        self::assertFileDoesNotExist($file . '-signature.sig');
        self::assertFileDoesNotExist($file . '-signature.mldsa87.sig');
    }

    /**
     * Tests that save() still passes with RSA only on hosts without
     * ML-DSA-87 support (updateserver without ML-DSA-87 signatures).
     *
     * @return void
     */
    public function testSavePassesRsaOnlyWithoutPqcSupport()
    {
        $file = $this->createFixtureFile();
        [$pubKeyFile, $key] = $this->createRsaKeyPair();

        $this->transfer->setSupportsPqc(false);
        $this->transfer->setCertFile($pubKeyFile);
        $this->transfer->setZipSavePath($this->tempDir . '/');
        $this->transfer->setDownloadUrl('file://' . $file);
        $this->transfer->setDownloadSignatureUrl('file://' . $file . '-signature.sig');

        file_put_contents($file . '-signature.sig', $this->signFileForRsa($key, $file));

        self::assertTrue($this->transfer->save());

        self::assertFileExists($this->tempDir . '/fixture.bin');
        self::assertFileExists($file . '-signature.sig');
    }

    /**
     * Tests that update() fails closed when the host supports ML-DSA-87 but
     * no local ML-DSA-87 signature is available (no RSA-only fallback).
     *
     * @return void
     */
    public function testUpdateFailsWhenPqcSignatureMissing()
    {
        $file = $this->createFixtureFile();
        $zipFile = $this->tempDir . '/update.zip';
        copy($file, $zipFile);
        [$pubKeyFile, $key] = $this->createRsaKeyPair();

        $this->transfer->setSupportsPqc(true);
        $this->transfer->setCertFile($pubKeyFile);
        $this->transfer->setZipSavePath($this->tempDir . '/');
        $this->transfer->setDownloadUrl('file://' . $zipFile);
        $this->transfer->setDownloadSignatureUrl('file://' . $zipFile . '-signature.sig');

        file_put_contents($zipFile . '-signature.sig', $this->signFileForRsa($key, $zipFile));

        self::assertFalse($this->transfer->update('2.2.2'));

        self::assertFileDoesNotExist($zipFile);
        self::assertFileDoesNotExist($this->tempDir . '/update.zip-signature.sig');

        self::assertContains(
            'Verification failed. Dropped the potentially damaged or manipulated files.',
            $this->transfer->getContent()
        );
    }

    /**
     * Tests that update() fails closed when the host supports ML-DSA-87 but
     * the local ML-DSA-87 signature has a wrong length (no RSA-only
     * fallback).
     *
     * @return void
     */
    public function testUpdateFailsWhenPqcSignatureWrongLength()
    {
        $file = $this->createFixtureFile();
        $zipFile = $this->tempDir . '/update.zip';
        copy($file, $zipFile);
        [$pubKeyFile, $key] = $this->createRsaKeyPair();

        $this->transfer->setSupportsPqc(true);
        $this->transfer->setCertFile($pubKeyFile);
        $this->transfer->setZipSavePath($this->tempDir . '/');
        $this->transfer->setDownloadUrl('file://' . $zipFile);
        $this->transfer->setDownloadSignatureUrl('file://' . $zipFile . '-signature.sig');

        file_put_contents($zipFile . '-signature.sig', $this->signFileForRsa($key, $zipFile));
        file_put_contents($zipFile . '-signature.mldsa87.sig', str_repeat('y', 4626));

        self::assertFalse($this->transfer->update('2.2.2'));

        self::assertFileDoesNotExist($zipFile);
        self::assertFileDoesNotExist($this->tempDir . '/update.zip-signature.sig');
        self::assertFileDoesNotExist($this->tempDir . '/update.zip-signature.mldsa87.sig');

        self::assertContains(
            'Verification failed. Dropped the potentially damaged or manipulated files.',
            $this->transfer->getContent()
        );
    }

    /**
     * Loads the ML-DSA-87 known answer fixture.
     *
     * @return array
     */
    private function getPqcProbe(): array
    {
        $probeFile = ROOT_PATH . '/certificate/pqc-probe.json';
        self::assertFileExists($probeFile);

        $probe = json_decode(file_get_contents($probeFile), true);
        self::assertIsArray($probe);
        self::assertArrayHasKey('publicKey', $probe);
        self::assertArrayHasKey('digest', $probe);
        self::assertArrayHasKey('signature', $probe);
        self::assertSame(128, strlen($probe['digest']));

        return $probe;
    }
}
