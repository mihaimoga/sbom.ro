<!--
MIT License

Copyright (c) 2026 Ștefan-Mihai MOGA

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
-->

<?php

function getLicenseName($licenseId, $sbom_licenses):string {
    foreach ($sbom_licenses as $license) {
        if (isset($license->licenseId) &&
        ($license->licenseId === $licenseId ||
        '(' . $license->licenseId . ')' === $licenseId)) {
            return $license->name;
        }
    }
    return $licenseId;
}

function getUsage($usageId, $sbom_relationships):string {
    foreach ($sbom_relationships as $relationship) {
        if (isset($relationship->relatedSpdxElement) &&
        $relationship->relatedSpdxElement === $usageId) {
            return $relationship->relationshipType;
        }
    }
    return 'Unknown';
}

$error = '';
$json = null;
$sbom_licenses = [];
$sbom_packages = [];
$sbom_relationships = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $upload = isset($_FILES['json_file']) ? $_FILES['json_file'] : null;

    if (!is_array($upload) || !isset($upload['error']) || !is_int($upload['error'])) {
        $error = 'No file was received. Select a JSON file and ensure it fits the server upload limit.';
    } elseif ($upload['error'] !== UPLOAD_ERR_OK) {
        switch ($upload['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $error = 'The file exceeds the server upload limit.';
                break;
            case UPLOAD_ERR_NO_FILE:
                $error = 'Please select a JSON file.';
                break;
            case UPLOAD_ERR_PARTIAL:
                $error = 'The file was only partially uploaded. Please try again.';
                break;
            default:
                $error = 'The server could not receive the file. Please try again later.';
        }
    } elseif (!isset($upload['tmp_name']) || !is_string($upload['tmp_name']) || !is_uploaded_file($upload['tmp_name'])) {
        $error = 'The uploaded file could not be verified.';
    } else {
        $content = file_get_contents($upload['tmp_name']);
        if ($content === false) {
            $error = 'The uploaded file could not be read.';
        } else {
            $data = json_decode($content, false, 512, JSON_BIGINT_AS_STRING);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $error = 'Invalid JSON: ' . json_last_error_msg();
            } else {
                $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
                if ($json === false) {
                    $error = 'The JSON content could not be displayed: ' . json_last_error_msg();
                    $json = null;
                } else {
                    $sbom_name = $data->name ?? 'Unknown';
                    $sbom_licenses = $data->hasExtractedLicensingInfos ?? [];
                    $sbom_packages = $data->packages ?? [];
                    $sbom_relationships = $data->relationships ?? [];
                    // echo htmlspecialchars(json_encode($sbom_licenses, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="utf-8">
		<title>Software Bill of Materials (SBOM)</title>
		<link rel="icon" type="image/png" href="romania-flag-square-icon-256.png">
		<link rel="apple-touch-icon" href="romania-flag-square-icon-256.png">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
		<style>
            body { display: flex; flex-direction: column; min-height: 100vh; }
            header, footer { background: black; color: white; padding: 1rem; text-align: center; position: sticky; z-index: 1000; }
            header { top: 0; }
            footer { bottom: 0; }
            main.container { flex: 1; padding: 1rem; }
			pre { white-space: pre-wrap; overflow-wrap: anywhere; }
		</style>
	</head>
	<body>
		<header>
			<strong>Software Bill of Materials (SBOM)</strong>
		</header>
		<main class="container">
			<p>Select a JSON file to parse and display its content. Files are processed without being saved to the website.</p>
			<form method="post" enctype="multipart/form-data" class="mb-4">
				<label for="json_file" class="form-label">JSON file</label>
				<input type="file" id="json_file" name="json_file" accept=".json,application/json" class="form-control mb-3" required>
				<button type="submit" class="btn btn-primary">Parse and show content</button>
			</form>
			<?php if ($error !== ''): ?>
				<div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
			<?php endif; ?>
			<?php if ($json !== null): ?>
                <section aria-labelledby="sbom-heading">
                    <h1 id="sbom-heading" class="h1"><?php echo htmlspecialchars($sbom_name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></h1>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover w-auto mx-auto">
                            <thead>
                                <tr>
                                    <th>Name and version</th>
                                    <th>License</th>
                                    <th>Usage</th>
                                    <th>Download</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($sbom_packages as $package): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($package->name ?? 'Unknown', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></strong> <?php echo htmlspecialchars($package->versionInfo ?? 'Unknown', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars(getLicenseName($package->licenseConcluded ?? 'Unknown', $sbom_licenses), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars(getUsage($package->SPDXID ?? 'Unknown', $sbom_relationships), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($package->downloadLocation ?? 'Unknown', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php foreach ($sbom_packages as $package): if ($package->licenseConcluded != $package->licenseDeclared) { ?>
                        <div class="alert alert-warning" role="alert">
                            <strong>Warning:</strong> The package <strong><?php echo htmlspecialchars($package->name ?? 'Unknown', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></strong> has a concluded license of <strong><?php echo htmlspecialchars($package->licenseConcluded ?? 'Unknown', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></strong> but a declared license of <strong><?php echo htmlspecialchars($package->licenseDeclared ?? 'Unknown', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></strong>.
                        </div>
                    <?php } endforeach; ?>
                </section>
				<section aria-labelledby="content-heading">
					<h2 id="content-heading" class="h4">JSON content</h2>
					<pre class="border rounded bg-light p-3"><code><?php echo htmlspecialchars($json, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></code></pre>
				</section>
			<?php endif; ?>
		</main>
		<footer>
			Website developed by <a href="https://www.moga.doctor/" target="_blank" rel="noopener noreferrer">Stefan-Mihai MOGA</a>
		</footer>
	</body>
</html>
