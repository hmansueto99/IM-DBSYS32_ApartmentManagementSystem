<?php

function retrieveData($conn, $sql, $params = []) {
    $stid = oci_parse($conn, $sql);

    if (!$stid) {
        $e = oci_error($conn);
        die("❌ Parse error: " . $e['message']);
    }

    foreach ($params as $placeholder => $value) {
        oci_bind_by_name($stid, $placeholder, $params[$placeholder]);
    }

    $r = oci_execute($stid);
    if (!$r) {
        $e = oci_error($stid);
        die("❌ Execute error: " . $e['message']);
    }

    $rows = [];
    while ($row = oci_fetch_assoc($stid)) {
        $rows[] = $row;
    }

    oci_free_statement($stid);
    return $rows;
}



function tableOperation($conn, $sql, $params = []) {
    $stid = oci_parse($conn, $sql);

    if (!$stid) {
        $e = oci_error($conn);
        die("❌ Parse error: " . $e['message']);
    }

    foreach ($params as $placeholder => $value) {
        oci_bind_by_name($stid, $placeholder, $params[$placeholder]);
    }

    $r = oci_execute($stid, OCI_COMMIT_ON_SUCCESS);
    if (!$r) {
        $e = oci_error($stid);
        die("❌ Execute error: " . $e['message']);
    }

    oci_free_statement($stid);
    return true;
}

?>

