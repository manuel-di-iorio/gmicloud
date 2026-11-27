package com.gmicloud;

import java.util.Collections;
import java.util.Map;

/** Response returned by every API call. */
public final class Response {
    public final boolean ok;
    public final int status;
    public final Map<String, Object> data;
    public final GmiError error;

    public Response(boolean ok, int status, Map<String, Object> data, GmiError error) {
        this.ok = ok;
        this.status = status;
        this.data = data == null ? Collections.<String, Object>emptyMap() : data;
        this.error = error;
    }

    public static Response success(int status, Map<String, Object> data) {
        return new Response(true, status, data, null);
    }

    public static Response failure(String code, String message, int status, boolean retryable) {
        return new Response(false, status, null, new GmiError(code, message, status, retryable));
    }
}
