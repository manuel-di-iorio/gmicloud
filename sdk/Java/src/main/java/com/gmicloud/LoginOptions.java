package com.gmicloud;

/** Options for {@link GmiCloud#login(LoginOptions)}. */
public final class LoginOptions {
    public boolean openBrowser = true;
    public int maxPolls = 60;
    public long pollIntervalMillis = 3000L;
}
