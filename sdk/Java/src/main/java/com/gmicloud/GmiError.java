package com.gmicloud;

/** Error returned by an API call. */
public final class GmiError {
    public final String code;
    public final String message;
    public final int status;
    public final boolean retryable;

    public GmiError(String code, String message, int status, boolean retryable) {
        this.code = code;
        this.message = message;
        this.status = status;
        this.retryable = retryable;
    }

    @Override
    public String toString() {
        return code + ": " + message;
    }
}
