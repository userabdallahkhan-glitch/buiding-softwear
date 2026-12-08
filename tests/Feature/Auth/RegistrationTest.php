<?php

test('public registration is disabled for invite-only access', function () {
    $this->get('/register')->assertNotFound();
});
