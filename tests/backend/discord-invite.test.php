<?php

declare(strict_types=1);

test('discord invite: accepts public invite URLs only', function () {
    assert_true(is_discord_invite_url('https://dsc.gg/krainw'));
    assert_true(is_discord_invite_url('https://discord.gg/example-code'));
    assert_true(is_discord_invite_url('https://discord.com/invite/example-code'));
    assert_true(!is_discord_invite_url('https://krai.network/'));
    assert_true(!is_discord_invite_url('https://example.com/invite/example-code'));
    assert_true(!is_discord_invite_url('http://discord.gg/example-code'));
    assert_true(!is_discord_invite_url('https://discord.com/channels/123/456'));
    assert_equal('https://dsc.gg/krainw', discord_invite_url_or_fallback('', 'https://dsc.gg/krainw'));
    assert_equal('https://dsc.gg/krainw', discord_invite_url_or_fallback('https://krai.network/', 'https://dsc.gg/krainw'));
    assert_equal('https://dsc.gg/krainw', discord_invite_url_or_fallback('', 'https://krai.network/'));
});
