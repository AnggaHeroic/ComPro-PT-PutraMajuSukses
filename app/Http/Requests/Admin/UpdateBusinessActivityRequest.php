<?php

namespace App\Http\Requests\Admin;

/** Aturan ubah sama dengan tambah; keunikan alamat mengabaikan data yang sedang diubah lewat parameter route. */
class UpdateBusinessActivityRequest extends StoreBusinessActivityRequest {}
