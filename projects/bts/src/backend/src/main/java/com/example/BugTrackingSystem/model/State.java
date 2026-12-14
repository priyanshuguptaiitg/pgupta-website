package com.example.BugTrackingSystem.model;

public enum State {
    Raised(0),Active(1),Resolved(2),Closed(3);
    private int type;
    State(int type)
    {
        this.type=type;
    }

    public int getValue()
    {
        return type;
    }

}
