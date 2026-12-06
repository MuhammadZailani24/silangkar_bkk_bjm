<?php
// Shared rendering for the normal Daftar Draft page and asynchronous search.
$wilayah_drafts = $draftData['items'];
$draftTotal = $draftData['total'];
$draftPage = $draftData['page'];
$draftPages = $draftData['pages'];
$draftPerPage = $draftData['per_page'];
$h = static function ($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$draftUrl = static function (int $page) use ($draftKeyword): string {
    return BASE_URL . '/pegawai-draft?' . http_build_query(['q'=>$draftKeyword,'page'=>$page]);
};
?>
<?php if (empty($wilayah_drafts)): ?>
    <div class="draft-empty"><?= !empty($selectedDraftId) ? 'Draft yang dipilih tidak tersedia atau bukan wilayah kerja Anda.' : ($draftKeyword !== '' ? 'Tidak ada draft yang cocok. Coba kata kunci lain.' : 'Belum ada draft laporan di wilayah kerja Anda.') ?></div>
<?php elseif (!$isDraftPage): ?>
            <div class="draft-activity-box" id="draft-activity-box" data-page="<?= $draftPage ?>" data-has-more="<?= $draftPage < $draftPages ? '1' : '0' ?>" tabindex="0" role="region" aria-label="Aktivitas draft, dapat digulir">
                <?php foreach ($draftActivityItems as $item): ?>
                    <a class="draft-activity-row" data-draft-id="<?= $item['id'] ?>" href="<?= $h($item['url']) ?>" title="<?= $h($item['title'] . ' — ' . $item['detail']) ?>">
                        <span class="draft-activity-copy">
                            <span class="draft-activity-title"><?= $h($item['title']) ?></span>
                            <span class="draft-activity-detail"><?= $h($item['detail']) ?></span>
                        </span>
                        <span class="draft-activity-arrow" aria-hidden="true">→</span>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="draft-list-footer">
                <span id="draft-activity-status" role="status">Gulir untuk melihat aktivitas lainnya jika tersedia.</span>
                <?php if ($draftPages > 1): ?>
                    <button type="button" class="draft-secondary draft-activity-more" id="draft-activity-more" hidden>Muat lebih banyak</button>
                <?php endif; ?>
            </div>
<?php else: ?>
            <div class="draft-grid">
                <?php foreach($wilayah_drafts as $draft): ?>
                <div class="draft-card-item" style="background: white; border: 1px solid #fde68a; padding: 18px; border-radius: 8px; position: relative;">
                    <span style="background: #fef3c7; color: #d97706; padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: bold;"><?= $h($draft->kategori_laporan) ?> - <?= $h($draft->sub_kategori ?? '-') ?></span>
                    
                    <h4 style="margin: 12px 0 5px 0; color: #1e293b; font-size: 16px;"><?= $h($draft->nama_kapal ?: '(Nama Kapal Belum Diisi)') ?></h4>
                    
                    <div style="font-size: 12px; color: #64748b; margin-bottom: 15px; background: #f8fafc; padding: 8px; border-radius: 6px; border: 1px dashed #cbd5e1;">
                        <span style="display:block; margin-bottom: 4px;">👤 <strong>Dibuat oleh:</strong> <?= $h($draft->nama_pembuat_awal ?? $draft->nama_pembuat) ?> 
                        <?php if(strtolower($draft->role) === 'admin'): ?><span style="background: #ef4444; color: white; padding: 2px 6px; border-radius: 4px; font-size: 10px; margin-left: 5px;">Admin</span><?php endif; ?>
                        </span>
                        <?php if (!empty($draft->petugas_pembantu)): ?>
                        <span style="display:block; margin-bottom: 4px;">🤝 <strong>Dibantu oleh:</strong> <?= $h($draft->petugas_pembantu) ?></span>
                        <?php endif; ?>
                        <span style="display:block; margin-bottom: 4px;">📅 Tanggal Pemeriksaan: <?= $h($draft->tanggal_pemeriksaan ?? '-') ?></span>
                        <span style="display:block;">⏰ Terakhir Simpan: <?= $h($draft->waktu_upload) ?></span>
                    </div>
                    
                    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                        <a href="<?= BASE_URL ?>/form-input?id_draft=<?= $draft->id_report ?>" style="background: #f59e0b; color: white; text-decoration: none; padding: 8px 15px; border-radius: 6px; font-size: 13px; font-weight: bold; display: inline-block; text-align: center; flex: 1;">Lanjutkan ➔</a>
                        
                        <!-- TOMBOL HAPUS HANYA MUNCUL JIKA PEMBUATNYA ADALAH PEGAWAI YANG LOGIN (BUKAN ADMIN & BUKAN PEGAWAI LAIN) -->
                        <?php if (strtolower($draft->role) !== 'admin' && $draft->id_user == $_SESSION['id_user']): ?>
                            <a data-post-action="1" href="<?= BASE_URL ?>/delete-report-pegawai?id=<?= $draft->id_report ?>" onclick="return confirm('Yakin ingin membuang draft ini? Seluruh file di dalamnya akan ikut terhapus permanen.');" style="background: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; text-decoration: none; padding: 8px 15px; border-radius: 6px; font-size: 13px; font-weight: bold; display: inline-block; text-align: center;">🗑️ Hapus</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="draft-list-footer">
                <span>Menampilkan <?= ($draftPage - 1) * $draftPerPage + 1 ?>–<?= ($draftPage - 1) * $draftPerPage + count($wilayah_drafts) ?> dari <?= number_format($draftTotal, 0, ',', '.') ?> draft</span>
                <?php if ($draftPages > 1): ?>
                    <nav class="draft-pagination" aria-label="Halaman draft">
                        <?php if ($draftPage > 1): ?><a href="<?= $h($draftUrl($draftPage - 1)) ?>">← Sebelumnya</a><?php endif; ?>
                        <?php $pageNumbers = array_unique(array_merge([1], range(max(1,$draftPage-1),min($draftPages,$draftPage+1)),[$draftPages])); sort($pageNumbers); $previous=0; ?>
                        <?php foreach ($pageNumbers as $number): ?>
                            <?php if ($previous && $number > $previous + 1): ?><span>…</span><?php endif; ?>
                            <?php if ($number === $draftPage): ?><span class="draft-current" aria-current="page"><?= $number ?></span><?php else: ?><a href="<?= $h($draftUrl($number)) ?>"><?= $number ?></a><?php endif; ?>
                            <?php $previous = $number; ?>
                        <?php endforeach; ?>
                        <?php if ($draftPage < $draftPages): ?><a href="<?= $h($draftUrl($draftPage + 1)) ?>">Berikutnya →</a><?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>
<?php endif; ?>
