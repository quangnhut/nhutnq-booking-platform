<?php

test('the health route responds', function () {
    $this->get('/up')->assertOk();
});
