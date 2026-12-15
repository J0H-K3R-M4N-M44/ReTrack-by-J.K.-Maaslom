<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\View;
use App\Models\CatalogModel;
use App\Services\AuditLogger;

class CatalogController
{
    private CatalogModel $catalog;

    public function __construct()
    {
        $this->catalog = new CatalogModel();
    }

    /**
     * Staff Device & Issue Catalog Manager (/catalog)
     * Accessible to Admin, Cashier, and Technician.
     */
    public function index(): void
    {
        Auth::requireRole(['admin', 'cashier', 'technician']);

        View::render('shared/catalog', [
            'title' => 'Device & Issue Catalog',
            'types' => $this->catalog->getTypes(false),
            'brands' => $this->catalog->getBrands(false),
            'models' => $this->catalog->getModels(false),
            'issues' => $this->catalog->getIssues(false),
            'activeTab' => $_GET['tab'] ?? 'types',
        ]);
    }

    public function apiCatalog(): void
    {
        Auth::requireRole(['admin', 'cashier', 'technician']);
        Helpers::json($this->catalog->getIntakeCatalogPayload());
    }

    public function saveType(): void
    {
        Auth::requireRole(['admin', 'cashier', 'technician']);
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            Helpers::flash('danger', 'Device type name is required.');
            Helpers::redirect('/catalog?tab=types');
        }
        try {
            $id = $this->catalog->addType($name);
            AuditLogger::log('CATALOG_TYPE_ADDED', 'device_type', $id, null, 'Added device type: ' . $name);
            Helpers::flash('success', "Device type '{$name}' added.");
        } catch (\PDOException $e) {
            Helpers::flash('danger', "Device type '{$name}' already exists.");
        }
        Helpers::redirect('/catalog?tab=types');
    }

    public function saveBrand(): void
    {
        Auth::requireRole(['admin', 'cashier', 'technician']);
        $typeId = (int) ($_POST['device_type_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($typeId <= 0 || $name === '') {
            Helpers::flash('danger', 'Select a device type and enter a brand name.');
            Helpers::redirect('/catalog?tab=brands');
        }
        try {
            $id = $this->catalog->addBrand($typeId, $name);
            AuditLogger::log('CATALOG_BRAND_ADDED', 'device_brand', $id, null, 'Added device brand: ' . $name);
            Helpers::flash('success', "Brand '{$name}' added.");
        } catch (\PDOException $e) {
            Helpers::flash('danger', "Brand '{$name}' already exists for that device type.");
        }
        Helpers::redirect('/catalog?tab=brands');
    }

    public function saveModel(): void
    {
        Auth::requireRole(['admin', 'cashier', 'technician']);
        $brandId = (int) ($_POST['brand_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($brandId <= 0 || $name === '') {
            Helpers::flash('danger', 'Select a brand and enter a model name.');
            Helpers::redirect('/catalog?tab=models');
        }
        try {
            $id = $this->catalog->addModel($brandId, $name);
            AuditLogger::log('CATALOG_MODEL_ADDED', 'device_model', $id, null, 'Added device model: ' . $name);
            Helpers::flash('success', "Model '{$name}' added.");
        } catch (\PDOException $e) {
            Helpers::flash('danger', "Model '{$name}' already exists under that brand.");
        }
        Helpers::redirect('/catalog?tab=models');
    }

    public function saveIssue(): void
    {
        Auth::requireRole(['admin', 'cashier', 'technician']);
        $typeId = !empty($_POST['device_type_id']) ? (int) $_POST['device_type_id'] : null;
        $title = trim((string) ($_POST['title'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? 'Hardware'));
        if ($title === '') {
            Helpers::flash('danger', 'Damage / issue description is required.');
            Helpers::redirect('/catalog?tab=issues');
        }
        $id = $this->catalog->addIssue($typeId, $title, $category);
        AuditLogger::log('CATALOG_ISSUE_ADDED', 'common_issue', $id, null, 'Added common issue: ' . $title);
        Helpers::flash('success', "Issue '{$title}' added to catalog.");
        Helpers::redirect('/catalog?tab=issues');
    }

    public function toggle(): void
    {
        Auth::requireRole(['admin', 'cashier', 'technician']);
        $table = (string) ($_POST['table'] ?? '');
        $id = (int) ($_POST['id'] ?? 0);
        $tab = (string) ($_POST['tab'] ?? 'types');
        if ($id > 0) {
            $this->catalog->toggleActive($table, $id);
            Helpers::flash('success', 'Catalog item status updated.');
        }
        Helpers::redirect('/catalog?tab=' . urlencode($tab));
    }
}
