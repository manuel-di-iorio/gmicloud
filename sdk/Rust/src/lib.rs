//! GMI Cloud SDK for Rust.
//!
//! The crate has two layers:
//! * [`protocol`] is dependency-free and contains the signing rules.
//! * [`Client`] adds HTTP, browser login and the offline queue (feature `http`, enabled by default).

pub mod protocol;

#[cfg(feature = "http")]
mod client;

#[cfg(feature = "http")]
pub use client::{ApiError, Client, ListOptions, LoginOptions, Response, ScoreOptions};

pub use protocol::{
    base64_encode, build_list_hash, build_score_request, format_score, percent_encode, sha1_hex,
    ScoreRequest, MAX_SYNC_BATCH, PROTOCOL_VERSION,
};

/// Crate version, aligned with the protocol version.
pub const VERSION: &str = env!("CARGO_PKG_VERSION");
