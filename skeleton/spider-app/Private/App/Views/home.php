<?php

declare(strict_types=1);

?>
<section>
    <h1>Spider</h1>
    <p>Your Spider application is running.</p>
    <ul>
        <li><a href="/search">Search the sample articles</a>, after <code>php bin/spider migrate</code> and <code>php bin/spider db:seed</code></li>
        <li><a href="/login">Sign-in form</a></li>
        <li><a href="/api/v1/health">API health check</a></li>
    </ul>
    <p>
        Application code lives in <code>Private/App/</code>: controllers in
        <code>Controllers/</code>, views in <code>Views/</code>. Routes are
        defined in <code>bootstrap.php</code>.
    </p>
</section>
