<?php

function redirect(string $page): never
{
    header('Location: ' . URLROOT . '/' . $page);
    exit;
}
