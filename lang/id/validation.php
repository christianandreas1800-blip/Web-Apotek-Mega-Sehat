<?php

return [
    'required' => ':attribute wajib diisi.',
    'required_if' => ':attribute wajib diisi.',
    'string' => ':attribute harus berupa teks.',
    'email' => 'Format email tidak valid.',
    'min' => [
        'string' => ':attribute minimal :min karakter.',
        'numeric' => ':attribute minimal :min.',
        'array' => ':attribute minimal berisi :min item.',
    ],
    'max' => [
        'string' => ':attribute maksimal :max karakter.',
        'numeric' => ':attribute maksimal :max.',
        'array' => ':attribute maksimal berisi :max item.',
    ],
    'between' => [
        'numeric' => ':attribute harus antara :min dan :max.',
        'string' => ':attribute harus antara :min dan :max karakter.',
    ],
    'gte' => [
        'numeric' => ':attribute harus lebih besar atau sama dengan :value.',
    ],
    'unique' => ':attribute sudah dipakai.',
    'confirmed' => 'Konfirmasi :attribute tidak sama.',
    'numeric' => ':attribute harus berupa angka.',
    'integer' => ':attribute harus berupa bilangan bulat.',
    'date' => ':attribute bukan tanggal yang valid.',
    'after' => ':attribute harus setelah :date.',
    'after_or_equal' => ':attribute tidak boleh sebelum :date.',
    'exists' => ':attribute yang dipilih tidak valid.',
    'in' => ':attribute yang dipilih tidak valid.',
    'distinct' => ':attribute memiliki nilai ganda.',
    'accepted' => ':attribute harus disetujui.',
    'alpha_dash' => ':attribute hanya boleh berisi huruf, angka, strip, dan garis bawah.',
    'current_password' => 'Password saat ini salah.',
    'array' => ':attribute harus berupa daftar.',
    'attributes' => [
        'password' => 'Password',
        'name' => 'Nama',
        'email' => 'Email',
        'quantity' => 'Jumlah',
        'unit_price' => 'Harga satuan',
    ],
];