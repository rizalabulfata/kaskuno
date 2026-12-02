<?php

return [
    'title' => 'Aktivitas Workspace',
    'empty' => 'Belum ada aktivitas tercatat.',
    'events' => [
        'workspace.created' => ':actor membuat workspace ":name".',
        'workspace.updated' => ':actor memperbarui pengaturan workspace.',
        'workspace.archived' => ':actor mengarsipkan workspace.',
        'workspace.restored' => ':actor mengaktifkan kembali workspace.',
        'workspace.ownership_transferred' => ':actor memindahkan kepemilikan ke :target.',
        'transaction.created' => ':actor mencatat :type_label :amount (:category).',
        'transaction.updated' => ':actor mengubah transaksi :type_label :amount.',
        'transaction.deleted' => ':actor menghapus transaksi :type_label :amount.',
        'budget.upserted' => ':actor mengatur anggaran :category sebesar :amount.',
        'debt.created' => ':actor mencatat :direction dengan :counterparty sebesar :amount.',
        'debt.paid' => ':actor mencatat pembayaran :counterparty sebesar :amount.',
        'saving_goal.created' => ':actor membuat target tabungan ":name".',
        'saving_entry.recorded' => ':actor mencatat :entry_type tabungan ":name" sebesar :amount.',
        'member.joined' => ':actor bergabung sebagai :role.',
        'member.left' => ':actor keluar dari workspace.',
        'member.removed' => ':actor mengeluarkan :target dari workspace.',
        'member.role_changed' => ':actor mengubah peran :target menjadi :role.',
    ],
];
