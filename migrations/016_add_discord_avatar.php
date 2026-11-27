<?php
return [
  'description' => 'Store the Discord avatar hash of each user (the image itself is cached locally at login)',
  'sql' => [
    "ALTER TABLE users ADD COLUMN auth_discord_avatar VARCHAR(64) NULL AFTER auth_discord_id",
  ],
];
