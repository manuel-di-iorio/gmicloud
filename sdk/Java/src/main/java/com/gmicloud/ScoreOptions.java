package com.gmicloud;

/** Options for {@link GmiCloud#sendScore(ScoreOptions)}. */
public final class ScoreOptions {
    public Integer leaderboardId;
    public double score;
    public String player = "";
    public String tags = "";
    public String insertMode;
    public String data = "";
    public String env;
    public String token;
}
