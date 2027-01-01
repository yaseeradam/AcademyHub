<?php

namespace App\Livewire\Billing;

use App\Support\Audit;
use App\Support\ReceiptContext;
use App\Support\SignatureGenerator;
use App\Support\TenantSettings;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Receipt Designs & Signature Settings')]
class ReceiptSettings extends Component
{
    use WithFileUploads;

    public string $receiptTemplate = 'royal';

    // Bursar signatory
    public string $bursarTitle = 'Bursar';
    public string $bursarSigMode = 'generated'; // generated | upload | blank
    public string $bursarSigName = 'yk';
    public string $bursarSigStyle = 'classic';
    public string $bursarSigColor = '#0b2a5b';
    public ?string $existingBursarSigImage = null;
    public $bursarSigUpload = null;

    // Principal / second signatory
    public bool $showPrincipalSig = true;
    public string $principalTitle = 'Principal';
    public string $principalSigMode = 'generated'; // generated | upload | blank
    public string $principalSigName = 'yk';
    public string $principalSigStyle = 'classic';
    public string $principalSigColor = '#0b2a5b';
    public ?string $existingPrincipalSigImage = null;
    public $principalSigUpload = null;

    // Display options
    public bool $showBalance = true;
    public bool $showWatermark = true;
    public string $footerNote = '';

    // Preview modal
    public bool $showPreviewModal = false;
    public string $previewTemplateKey = 'royal';
    public string $previewTemplateTitle = 'Royal Wave';

    public string $savedMessage = '';

    public function mount(): void
    {
        abort_unless(
            in_array(auth()->user()?->role, ['admin', 'bursar', 'proprietor'], true),
            403
        );

        $tenantId = auth()->user()?->tenant_id ?? TenantSettings::tenantId();
        $raw = ReceiptContext::loadRawSettings($tenantId);

        $tpl = strtolower(trim((string) ($raw['receipt_template'] ?? 'royal')));
        $this->receiptTemplate = array_key_exists($tpl, ReceiptContext::TEMPLATES) ? $tpl : 'royal';

        $this->bursarTitle = trim((string) ($raw['receipt_bursar_title'] ?? '')) ?: 'Bursar';
        $this->existingBursarSigImage = $raw['receipt_bursar_sig_image'] ?? ($raw['rc_bursar_signature_image'] ?? null);
        $this->bursarSigMode = in_array($raw['receipt_bursar_sig_mode'] ?? '', ['generated', 'upload', 'blank'], true)
            ? $raw['receipt_bursar_sig_mode']
            : ($this->existingBursarSigImage ? 'upload' : 'generated');
        $this->bursarSigName = trim((string) ($raw['receipt_bursar_sig_name'] ?? '')) ?: 'yk';
        $this->bursarSigStyle = array_key_exists($raw['receipt_bursar_sig_style'] ?? '', SignatureGenerator::STYLES)
            ? $raw['receipt_bursar_sig_style']
            : 'classic';
        $this->bursarSigColor = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($raw['receipt_bursar_sig_color'] ?? ''))
            ? $raw['receipt_bursar_sig_color']
            : '#0b2a5b';

        $this->showPrincipalSig = array_key_exists('receipt_show_principal_sig', $raw)
            ? filter_var($raw['receipt_show_principal_sig'], FILTER_VALIDATE_BOOLEAN)
            : true;
        $this->principalTitle = trim((string) ($raw['receipt_principal_title'] ?? '')) ?: 'Principal';
        $this->existingPrincipalSigImage = $raw['receipt_principal_sig_image'] ?? ($raw['rc_principal_signature_image'] ?? null);
        $this->principalSigMode = in_array($raw['receipt_principal_sig_mode'] ?? '', ['generated', 'upload', 'blank'], true)
            ? $raw['receipt_principal_sig_mode']
            : ($this->existingPrincipalSigImage ? 'upload' : 'generated');
        $this->principalSigName = trim((string) ($raw['receipt_principal_sig_name'] ?? '')) ?: 'yk';
        $this->principalSigStyle = array_key_exists($raw['receipt_principal_sig_style'] ?? '', SignatureGenerator::STYLES)
            ? $raw['receipt_principal_sig_style']
            : 'classic';
        $this->principalSigColor = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($raw['receipt_principal_sig_color'] ?? ''))
            ? $raw['receipt_principal_sig_color']
            : '#0b2a5b';

        $this->showBalance = array_key_exists('receipt_show_balance', $raw)
            ? filter_var($raw['receipt_show_balance'], FILTER_VALIDATE_BOOLEAN)
            : true;
        $this->showWatermark = array_key_exists('receipt_show_watermark', $raw)
            ? filter_var($raw['receipt_show_watermark'], FILTER_VALIDATE_BOOLEAN)
            : true;
        $this->footerNote = (string) ($raw['receipt_footer_note'] ?? '');
    }

    public function openPreview(string $templateKey): void
    {
        if (! array_key_exists($templateKey, ReceiptContext::TEMPLATES)) {
            return;
        }
        $this->previewTemplateKey = $templateKey;
        $this->previewTemplateTitle = ReceiptContext::TEMPLATES[$templateKey]['title'];
        $this->showPreviewModal = true;
    }

    public function removeBursarImage(): void
    {
        if ($this->existingBursarSigImage) {
            Storage::disk('uploads')->delete($this->existingBursarSigImage);
        }
        $this->existingBursarSigImage = null;
        $this->bursarSigUpload = null;
        if ($this->bursarSigMode === 'upload') {
            $this->bursarSigMode = 'generated';
        }

        $tenantId = auth()->user()?->tenant_id ?? TenantSettings::tenantId();
        TenantSettings::updateForTenant([
            'receipt_bursar_sig_image' => null,
            'receipt_bursar_sig_mode'  => $this->bursarSigMode,
        ], $tenantId);
    }

    public function removePrincipalImage(): void
    {
        if ($this->existingPrincipalSigImage) {
            Storage::disk('uploads')->delete($this->existingPrincipalSigImage);
        }
        $this->existingPrincipalSigImage = null;
        $this->principalSigUpload = null;
        if ($this->principalSigMode === 'upload') {
            $this->principalSigMode = 'generated';
        }

        $tenantId = auth()->user()?->tenant_id ?? TenantSettings::tenantId();
        TenantSettings::updateForTenant([
            'receipt_principal_sig_image' => null,
            'receipt_principal_sig_mode'  => $this->principalSigMode,
        ], $tenantId);
    }

    public function save(): void
    {
        abort_unless(
            in_array(auth()->user()?->role, ['admin', 'bursar', 'proprietor'], true),
            403
        );

        $this->validate([
            'receiptTemplate'    => 'required|in:' . implode(',', ReceiptContext::templateKeys()),
            'bursarTitle'        => 'required|string|max:50',
            'bursarSigMode'      => 'required|in:generated,upload,blank',
            'bursarSigName'      => 'nullable|string|max:60',
            'bursarSigStyle'     => 'required|in:' . implode(',', array_keys(SignatureGenerator::STYLES)),
            'bursarSigColor'     => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'bursarSigUpload'    => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'showPrincipalSig'   => 'boolean',
            'principalTitle'     => 'required|string|max:50',
            'principalSigMode'   => 'required|in:generated,upload,blank',
            'principalSigName'   => 'nullable|string|max:60',
            'principalSigStyle'  => 'required|in:' . implode(',', array_keys(SignatureGenerator::STYLES)),
            'principalSigColor'  => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'principalSigUpload' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'showBalance'        => 'boolean',
            'showWatermark'      => 'boolean',
            'footerNote'         => 'nullable|string|max:600',
        ]);

        $tenantId = auth()->user()?->tenant_id ?? TenantSettings::tenantId();
        $subdir = $tenantId ? "school-assets/tenant_{$tenantId}" : 'school-assets';

        $bursarImagePath = $this->existingBursarSigImage;
        if ($this->bursarSigUpload) {
            $ext = $this->bursarSigUpload->getClientOriginalExtension() ?: 'png';
            $filename = 'receipt-bursar-sig-' . now()->format('YmdHis') . '.' . $ext;
            $stored = str_replace('\\', '/', (string) $this->bursarSigUpload->storeAs($subdir, $filename, 'uploads'));
            if ($bursarImagePath && $bursarImagePath !== $stored && str_contains($bursarImagePath, 'receipt-bursar-sig-')) {
                Storage::disk('uploads')->delete($bursarImagePath);
            }
            $bursarImagePath = $stored;
            $this->existingBursarSigImage = $stored;
            $this->bursarSigUpload = null;
            $this->bursarSigMode = 'upload';
        }

        $principalImagePath = $this->existingPrincipalSigImage;
        if ($this->principalSigUpload) {
            $ext = $this->principalSigUpload->getClientOriginalExtension() ?: 'png';
            $filename = 'receipt-principal-sig-' . now()->format('YmdHis') . '.' . $ext;
            $stored = str_replace('\\', '/', (string) $this->principalSigUpload->storeAs($subdir, $filename, 'uploads'));
            if ($principalImagePath && $principalImagePath !== $stored && str_contains($principalImagePath, 'receipt-principal-sig-')) {
                Storage::disk('uploads')->delete($principalImagePath);
            }
            $principalImagePath = $stored;
            $this->existingPrincipalSigImage = $stored;
            $this->principalSigUpload = null;
            $this->principalSigMode = 'upload';
        }

        $updates = [
            'receipt_template'            => $this->receiptTemplate,
            'receipt_bursar_title'        => trim($this->bursarTitle) ?: 'Bursar',
            'receipt_bursar_sig_mode'     => $this->bursarSigMode,
            'receipt_bursar_sig_name'     => trim($this->bursarSigName) ?: 'yk',
            'receipt_bursar_sig_style'    => $this->bursarSigStyle,
            'receipt_bursar_sig_color'    => $this->bursarSigColor,
            'receipt_bursar_sig_image'    => $bursarImagePath,
            'receipt_show_principal_sig'  => $this->showPrincipalSig,
            'receipt_principal_title'     => trim($this->principalTitle) ?: 'Principal',
            'receipt_principal_sig_mode'  => $this->principalSigMode,
            'receipt_principal_sig_name'  => trim($this->principalSigName) ?: 'yk',
            'receipt_principal_sig_style' => $this->principalSigStyle,
            'receipt_principal_sig_color' => $this->principalSigColor,
            'receipt_principal_sig_image' => $principalImagePath,
            'receipt_show_balance'        => $this->showBalance,
            'receipt_show_watermark'      => $this->showWatermark,
            'receipt_footer_note'         => trim($this->footerNote),
        ];

        TenantSettings::updateForTenant($updates, $tenantId);

        Audit::log('billing.receipt_settings.updated', null, [
            'template' => $this->receiptTemplate,
            'bursar_mode' => $this->bursarSigMode,
            'principal_mode' => $this->principalSigMode,
        ]);

        $this->savedMessage = 'Receipt design and signature settings saved! All new and downloaded receipts now use your updated design.';
        $this->dispatch('alert', message: 'Receipt settings saved successfully!', type: 'success');
    }

    public function getPreviewQueryProperty(): string
    {
        return http_build_query([
            'bursar_title'    => $this->bursarTitle,
            'bursar_mode'     => $this->bursarSigMode,
            'bursar_name'     => $this->bursarSigName,
            'bursar_style'    => $this->bursarSigStyle,
            'bursar_color'    => $this->bursarSigColor,
            'show_principal'  => $this->showPrincipalSig ? '1' : '0',
            'principal_title' => $this->principalTitle,
            'principal_mode'  => $this->principalSigMode,
            'principal_name'  => $this->principalSigName,
            'principal_style' => $this->principalSigStyle,
            'principal_color' => $this->principalSigColor,
            'show_balance'    => $this->showBalance ? '1' : '0',
            'show_watermark'  => $this->showWatermark ? '1' : '0',
        ]);
    }

    public function render()
    {
        return view('livewire.billing.receipt-settings', [
            'templates'       => ReceiptContext::TEMPLATES,
            'sigStyles'       => SignatureGenerator::STYLES,
            'sigColors'       => SignatureGenerator::COLORS,
            'bursarSvg'       => SignatureGenerator::toSvg($this->bursarSigName ?: 'yk', $this->bursarSigStyle, $this->bursarSigColor),
            'principalSvg'    => SignatureGenerator::toSvg($this->principalSigName ?: 'yk', $this->principalSigStyle, $this->principalSigColor),
            'bursarImgUri'    => ReceiptContext::imageToDataUri($this->existingBursarSigImage),
            'principalImgUri' => ReceiptContext::imageToDataUri($this->existingPrincipalSigImage),
        ]);
    }
}
