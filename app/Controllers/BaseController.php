<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController memuat komponen dan menjalankan inisialisasi yang dibutuhkan
 * oleh semua controller aplikasi.
 *
 * Gunakan kelas ini sebagai induk saat membuat controller baru.
 *
 * ```
 * class Home extends BaseController
 * ```
 *
 * Demi keamanan, gunakan protected atau private untuk setiap metode tambahan
 * agar metode tersebut tidak dapat dipanggil langsung melalui URL.
 */
abstract class BaseController extends Controller
{
    /**
     * Deklarasikan setiap properti yang akan diisi saat inisialisasi.
     * Sejak PHP 8.2, pembuatan properti dinamis sudah ditandai sebagai deprecated.
     */
    // protected $session;

    /**
     * @param CLIRequest|IncomingRequest $request
     *
     * @return void
     */
    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger
    ) {
        // Daftarkan helper yang dibutuhkan oleh semua controller turunan di sini.
        // Lakukan sebelum memanggil parent::initController() agar CodeIgniter memuat helper tersebut.
        // $this->helpers = ['form', 'url'];

        // Pertahankan pemanggilan ini agar CodeIgniter menginisialisasi request, response, dan logger.
        parent::initController($request, $response, $logger);

        // Setelah inisialisasi, muat model, pustaka, atau layanan yang digunakan bersama.
        // $this->session = service('session');
    }
}
