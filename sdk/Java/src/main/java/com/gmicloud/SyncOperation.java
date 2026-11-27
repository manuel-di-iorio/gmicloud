package com.gmicloud;

import java.util.LinkedHashMap;
import java.util.Map;
import java.util.UUID;

/** One queued score.submit operation. */
public final class SyncOperation {
    public String opId;
    public String type = "score.submit";
    public Map<String, Object> payload = new LinkedHashMap<String, Object>();

    public SyncOperation() {
        this.opId = UUID.randomUUID().toString().replace("-", "");
    }

    public SyncOperation(String opId, String type, Map<String, Object> payload) {
        this.opId = opId;
        this.type = type;
        this.payload = payload == null ? new LinkedHashMap<String, Object>() : payload;
    }
}
