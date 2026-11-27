use gmi_cloud::{
    base64_encode, build_list_hash, build_score_request, format_score, percent_encode,
};

#[test]
fn public_score_submission() {
    let request = build_score_request(
        "test-secret",
        Some(42).map(|_| 1).unwrap(),
        Some(42),
        Some("weekly"),
        "1337",
        "~~~",
    );
    assert_eq!(
        request.signed,
        "game=1&leaderboard_id=42&tags=weekly&score=1337&player=fn5+"
    );
    assert_eq!(request.hash, "14c813033498f4ec178c57e5cefb5feb6b69935a");
    assert_eq!(
        request.body,
        "game=1&leaderboard_id=42&tags=weekly&score=1337&player=fn5%2B&hash=14c813033498f4ec178c57e5cefb5feb6b69935a"
    );
    assert_eq!(request.player_base64, "fn5+");
}

#[test]
fn private_list_hash() {
    assert_eq!(
        build_list_hash("test-secret", 1, 42),
        "da2b50c191ddce85c1793d60ca3423b52db5205c"
    );
}

#[test]
fn sync_payload() {
    let request = build_score_request("test-secret", 1, Some(42), None, "1337", "~~~");
    assert_eq!(
        request.signed,
        "game=1&leaderboard_id=42&score=1337&player=fn5+"
    );
    assert_eq!(request.hash, "114618ce57e015fe58591bfcd33514d3b8180c7f");
}

#[test]
fn encoding_and_score_format() {
    assert_eq!(base64_encode("~~~"), "fn5+");
    assert_eq!(base64_encode("Player One"), "UGxheWVyIE9uZQ==");
    assert_eq!(percent_encode("fn5+"), "fn5%2B");
    assert_eq!(percent_encode("UGxheWVyIE9uZQ=="), "UGxheWVyIE9uZQ%3D%3D");
    assert_eq!(format_score(1337.0), "1337");
    assert_eq!(format_score(12.5), "12.5");
}
